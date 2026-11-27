<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\DepartmentCatalog;
use App\Models\FacilityDepartment;
use App\Models\FacilityEquipment;
use App\Models\FacilityImage;
use App\Models\FacilityNeed;
use App\Models\HealthFacility;
use App\Models\Locality;
use App\Models\StaffAssignment;
use App\Models\StaffMember;
use App\Models\UserAccount;
use App\Services\AuthSessionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase2ModulesTest extends TestCase
{
    use RefreshDatabase;

    private const VALID_1X1_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

    private UserAccount $admin;

    private UserAccount $ministryUser;

    private string $adminToken;

    private string $ministryToken;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->admin = UserAccount::create([
            'full_name' => 'Phase 2 Admin',
            'email' => 'phase2.admin@health.gov.sd',
            'password_hash' => password_hash('AdminPass#2026!', PASSWORD_ARGON2ID),
            'role' => UserAccount::ROLE_SYSTEM_ADMIN,
            'is_active' => true,
        ]);

        $this->ministryUser = UserAccount::create([
            'full_name' => 'Phase 2 Ministry',
            'email' => 'phase2.ministry@health.gov.sd',
            'password_hash' => password_hash('MinistryPass#2026!', PASSWORD_ARGON2ID),
            'role' => UserAccount::ROLE_MINISTRY_USER,
            'is_active' => true,
        ]);

        $sessions = app(AuthSessionService::class);
        $req = Request::create('/api/v1/auth/login', 'POST', [], [], [], ['REMOTE_ADDR' => '127.0.0.1']);
        $this->adminToken = $sessions->attemptLogin($this->admin->email, 'AdminPass#2026!', $req)['access_token'];
        $this->ministryToken = $sessions->attemptLogin($this->ministryUser->email, 'MinistryPass#2026!', $req)['access_token'];
    }

    public function test_facility_crud_filtering_publication_archival_and_rbac(): void
    {
        $kosti = Locality::where('code', 'KOSTI')->firstOrFail();

        // Unauthenticated cannot access management endpoint
        $this->getJson('/api/v1/facilities')->assertStatus(401);

        // Validation rejects icu_beds > total_beds
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/facilities', [
                'code' => 'KOSTI-BAD-01',
                'name_ar' => 'مستشفى تجريبي',
                'name_en' => 'Test Hospital',
                'facility_type' => 'GENERAL_HOSPITAL',
                'ownership_type' => 'GOVERNMENT',
                'locality_id' => $kosti->id,
                'operational_status' => 'ACTIVE',
                'is_emergency_24_7' => true,
                'total_beds' => 10,
                'icu_beds' => 20,
            ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');

        // Ministry user creates facility as DRAFT
        $created = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/facilities', [
                'code' => 'KOSTI-TH-01',
                'name_ar' => 'مستشفى كوستي التعليمي',
                'name_en' => 'Kosti Teaching Hospital',
                'facility_type' => 'TEACHING_HOSPITAL',
                'ownership_type' => 'GOVERNMENT',
                'locality_id' => $kosti->id,
                'public_phone' => '+249120000001',
                'internal_phone' => '+249129999999',
                'internal_email' => 'director.kosti@health.gov.sd',
                'operational_status' => 'ACTIVE',
                'is_emergency_24_7' => true,
                'total_beds' => 120,
                'icu_beds' => 12,
                'notes' => 'Internal ministry inspection note',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.publication_status', 'DRAFT')
            ->assertJsonPath('data.locality.code', 'KOSTI')
            ->json('data');

        $facilityId = $created['id'];

        // Draft facility must NOT appear on public endpoints
        $this->getJson('/api/v1/public/facilities')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/public/facilities/{$facilityId}")->assertStatus(404);

        // Publish facility
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/facilities/{$facilityId}/publish")
            ->assertStatus(200)
            ->assertJsonPath('data.publication_status', 'PUBLISHED');

        // Public detail returns only public-safe attributes (no internal contacts/notes)
        $publicDetail = $this->getJson("/api/v1/public/facilities/{$facilityId}")
            ->assertStatus(200)
            ->json('data');

        $this->assertSame('KOSTI-TH-01', $publicDetail['code']);
        $this->assertSame('+249120000001', $publicDetail['public_phone']);
        $this->assertArrayNotHasKey('internal_phone', $publicDetail);
        $this->assertArrayNotHasKey('internal_email', $publicDetail);
        $this->assertArrayNotHasKey('notes', $publicDetail);

        // Search & filter in public & internal endpoints
        $this->getJson('/api/v1/public/facilities?search=Kosti&locality_id='.$kosti->id)
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        // MINISTRY_USER cannot hard-delete facilities (SYSTEM_ADMIN only)
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->deleteJson("/api/v1/facilities/{$facilityId}")
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'FORBIDDEN');

        // Archive facility and verify public access disappears
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/facilities/{$facilityId}/archive", ['archive_reason' => 'Renovation'])
            ->assertStatus(200)
            ->assertJsonPath('data.publication_status', 'ARCHIVED');
        $this->getJson("/api/v1/public/facilities/{$facilityId}")->assertStatus(404);

        // SYSTEM_ADMIN can delete unreferenced facility
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->deleteJson("/api/v1/facilities/{$facilityId}")
            ->assertStatus(200);

        $this->assertNotNull(AuditLog::where('event_type', 'FACILITY_CREATED')->first());
        $this->assertNotNull(AuditLog::where('event_type', 'FACILITY_PUBLISHED')->first());
        $this->assertNotNull(AuditLog::where('event_type', 'FACILITY_ARCHIVED')->first());
        $this->assertNotNull(AuditLog::where('event_type', 'FACILITY_DELETED')->first());
    }

    public function test_facility_departments_use_exact_15_catalog_and_keep_ent_dermatology_separate(): void
    {
        $this->assertSame(15, DepartmentCatalog::count());

        $facility = $this->createFacility('RABAK', 'RABAK-GH-01');
        $ent = DepartmentCatalog::where('code', 'ENT')->firstOrFail();
        $derm = DepartmentCatalog::where('code', 'DERMATOLOGY')->firstOrFail();

        $this->assertNotSame($ent->id, $derm->id);

        $entDeptId = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/facilities/{$facility->id}/departments", [
                'department_catalog_id' => $ent->id,
                'operational_status' => 'OPERATIONAL',
                'bed_capacity' => 8,
                'service_hours' => '08:00-15:00',
            ])
            ->assertStatus(201)
            ->json('data.id');

        // MINISTRY_USER can update department
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->putJson("/api/v1/facilities/{$facility->id}/departments/{$entDeptId}", [
                'operational_status' => 'LIMITED',
                'bed_capacity' => 6,
            ])
            ->assertStatus(200);

        // MINISTRY_USER cannot delete department (403)
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->deleteJson("/api/v1/facilities/{$facility->id}/departments/{$entDeptId}")
            ->assertStatus(403);

        // SYSTEM_ADMIN can delete unreferenced department
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->deleteJson("/api/v1/facilities/{$facility->id}/departments/{$entDeptId}")
            ->assertStatus(200);

        // Re-add ENT so both ENT and DERMATOLOGY remain separate
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/facilities/{$facility->id}/departments", [
                'department_catalog_id' => $ent->id,
                'operational_status' => 'OPERATIONAL',
                'bed_capacity' => 8,
            ])
            ->assertStatus(201);

        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/facilities/{$facility->id}/departments", [
                'department_catalog_id' => $derm->id,
                'operational_status' => 'LIMITED',
                'bed_capacity' => 2,
            ])
            ->assertStatus(201);

        // Duplicate catalog entry on same facility rejected
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/facilities/{$facility->id}/departments", [
                'department_catalog_id' => $ent->id,
                'operational_status' => 'OPERATIONAL',
                'bed_capacity' => 4,
            ])
            ->assertStatus(422);

        // Still exactly 15 official catalog departments
        $this->assertSame(15, DepartmentCatalog::count());
    }

    public function test_staff_and_assignments_preserve_history_and_prevent_cross_facility_departments(): void
    {
        $facilityA = $this->createFacility('KOSTI', 'FAC-A');
        $facilityB = $this->createFacility('AD_DUEIM', 'FAC-B');

        $icuCatalog = DepartmentCatalog::where('code', 'ICU')->firstOrFail();
        $deptB = FacilityDepartment::create([
            'facility_id' => $facilityB->id,
            'department_catalog_id' => $icuCatalog->id,
            'operational_status' => 'OPERATIONAL',
            'bed_capacity' => 6,
        ]);
        $deptA = FacilityDepartment::create([
            'facility_id' => $facilityA->id,
            'department_catalog_id' => $icuCatalog->id,
            'operational_status' => 'OPERATIONAL',
            'bed_capacity' => 10,
        ]);

        // Create staff member (no login account created)
        $staffData = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/staff', [
                'employee_code' => 'DOC-1001',
                'full_name_ar' => 'د. أحمد محمد',
                'full_name_en' => 'Dr. Ahmed Mohamed',
                'cadre_category' => 'SPECIALIST',
                'specialization_ar' => 'العناية المكثفة',
                'employment_type' => 'PERMANENT',
                'employment_status' => 'ACTIVE',
                'primary_facility_id' => $facilityA->id,
                'private_phone' => '+249911111111',
                'private_email' => 'ahmed.private@example.com',
            ])
            ->assertStatus(201)
            ->json('data');

        $staffId = $staffData['id'];
        // Confirm no login account created for clinical staff
        $this->assertSame(2, UserAccount::count());

        // Cross-facility department assignment rejected at API validation (422)
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/staff-assignments', [
                'staff_member_id' => $staffId,
                'facility_id' => $facilityA->id,
                'facility_department_id' => $deptB->id,
                'assignment_role_ar' => 'طبيب مناوب',
                'start_date' => '2026-11-01',
            ])
            ->assertStatus(422);

        // Cross-facility department assignment ALSO blocked by MySQL composite FK
        $caughtDbFk = false;
        try {
            DB::insert(
                'INSERT INTO staff_assignments (staff_member_id, facility_id, facility_department_id, assignment_role_ar, start_date, is_current, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, 1, ?, NOW(), NOW())',
                [$staffId, $facilityA->id, $deptB->id, 'Raw SQL Bypass Attempt', '2026-11-01', 'ACTIVE']
            );
        } catch (QueryException) {
            $caughtDbFk = true;
        }
        $this->assertTrue($caughtDbFk);

        // Valid assignment succeeds
        $assignment = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson('/api/v1/staff-assignments', [
                'staff_member_id' => $staffId,
                'facility_id' => $facilityA->id,
                'facility_department_id' => $deptA->id,
                'assignment_role_ar' => 'أخصائي عناية مكثفة',
                'start_date' => '2026-11-01',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.is_current', true)
            ->json('data');

        $assignId = $assignment['id'];

        // End assignment non-destructively (preserves historical record)
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/staff-assignments/{$assignId}/end", [
                'end_date' => '2026-11-20',
                'status' => 'TRANSFERRED',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.is_current', false)
            ->assertJsonPath('data.status', 'TRANSFERRED');

        // Ended assignment cannot be mutated (409 history lock)
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->putJson("/api/v1/staff-assignments/{$assignId}", [
                'assignment_role_ar' => 'Modified History',
            ])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'ASSIGNMENT_HISTORY_LOCKED');

        // Staff with assignment history cannot be deleted even by SYSTEM_ADMIN (409)
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->deleteJson("/api/v1/staff/{$staffId}")
            ->assertStatus(409);

        // Facility with dependencies cannot be hard-deleted (409)
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->deleteJson("/api/v1/facilities/{$facilityA->id}")
            ->assertStatus(409);
    }

    public function test_equipment_and_needs_validation_idor_protection_and_rbac(): void
    {
        $facilityA = $this->createFacility('KOSTI', 'EQ-A', HealthFacility::PUBLICATION_PUBLISHED);
        $facilityB = $this->createFacility('RABAK', 'EQ-B');
        $labCatalog = DepartmentCatalog::where('code', 'LABORATORIES')->firstOrFail();

        $deptB = FacilityDepartment::create([
            'facility_id' => $facilityB->id,
            'department_catalog_id' => $labCatalog->id,
            'operational_status' => 'OPERATIONAL',
            'bed_capacity' => 0,
        ]);

        // Cross-facility department rejected for equipment and needs
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/facilities/{$facilityA->id}/equipment", [
                'facility_department_id' => $deptB->id,
                'name_ar' => 'جهاز تحليل دم',
                'category' => 'LABORATORY',
                'quantity_total' => 2,
                'quantity_functional' => 2,
                'condition_status' => 'GOOD',
            ])
            ->assertStatus(422);

        // Invalid quantity_functional > quantity_total rejected
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/facilities/{$facilityA->id}/equipment", [
                'name_ar' => 'جهاز تحليل دم',
                'category' => 'LABORATORY',
                'quantity_total' => 2,
                'quantity_functional' => 5,
                'condition_status' => 'GOOD',
            ])
            ->assertStatus(422);

        $equipId = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/facilities/{$facilityA->id}/equipment", [
                'asset_code' => 'EQ-001',
                'name_ar' => 'جهاز أشعة سينية',
                'category' => 'RADIOLOGY',
                'quantity_total' => 3,
                'quantity_functional' => 2,
                'condition_status' => 'FAIR',
            ])
            ->assertStatus(201)
            ->json('data.id');

        $needId = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->postJson("/api/v1/facilities/{$facilityA->id}/needs", [
                'category' => 'POWER_WATER',
                'title_ar' => 'مولد كهربائي احتياطي',
                'description' => 'مطلوب لتأمين تغذية قسم الطوارئ على مدار الساعة',
                'priority' => 'CRITICAL',
                'requested_quantity' => 1,
                'reported_date' => '2026-11-27',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'OPEN')
            ->json('data.id');

        // Public facility endpoint MUST NOT expose equipment or needs
        $publicFacility = $this->getJson("/api/v1/public/facilities/{$facilityA->id}")
            ->assertStatus(200)
            ->json('data');
        $this->assertArrayNotHasKey('equipment', $publicFacility);
        $this->assertArrayNotHasKey('needs', $publicFacility);

        // IDOR/BOLA: accessing facility A's equipment or need via facility B route returns 404
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->putJson("/api/v1/facilities/{$facilityB->id}/equipment/{$equipId}", ['quantity_total' => 1])
            ->assertStatus(404);
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->putJson("/api/v1/facilities/{$facilityB->id}/needs/{$needId}", ['status' => 'APPROVED'])
            ->assertStatus(404);

        // MINISTRY_USER cannot delete equipment or needs (403)
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->deleteJson("/api/v1/facilities/{$facilityA->id}/equipment/{$equipId}")
            ->assertStatus(403);
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->deleteJson("/api/v1/facilities/{$facilityA->id}/needs/{$needId}")
            ->assertStatus(403);

        // Update need status to FULFILLED sets resolved_at
        $resolvedNeed = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->putJson("/api/v1/facilities/{$facilityA->id}/needs/{$needId}", ['status' => 'FULFILLED'])
            ->assertStatus(200)
            ->json('data');
        $this->assertNotNull($resolvedNeed['resolved_at']);

        // SYSTEM_ADMIN deletes equipment & need
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->deleteJson("/api/v1/facilities/{$facilityA->id}/equipment/{$equipId}")
            ->assertStatus(200);
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->deleteJson("/api/v1/facilities/{$facilityA->id}/needs/{$needId}")
            ->assertStatus(200);
    }

    public function test_image_upload_magic_byte_validation_authorization_and_lifecycle(): void
    {
        Storage::fake('facility_images');

        $facility = $this->createFacility('KOSTI', 'IMG-FAC', HealthFacility::PUBLICATION_PUBLISHED);
        $otherFacility = $this->createFacility('RABAK', 'IMG-OTHER', HealthFacility::PUBLICATION_PUBLISHED);

        // Reject disguised PHP script claiming .jpg extension
        $fakePhpFile = UploadedFile::fake()->createWithContent('malicious.jpg', '<?php echo "pwn"; ?>');
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->post("/api/v1/facilities/{$facility->id}/images", [
                'image' => $fakePhpFile,
                'visibility' => 'PUBLIC',
                'image_type' => 'EXTERIOR',
            ], ['Accept' => 'application/json'])
            ->assertStatus(422);

        // Upload valid PNG as PRIVATE image
        $pngBytes = base64_decode(self::VALID_1X1_PNG_BASE64, true);
        $validPrivateFile = UploadedFile::fake()->createWithContent('../../evil_name.png', $pngBytes);

        $privateImage = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->post("/api/v1/facilities/{$facility->id}/images", [
                'image' => $validPrivateFile,
                'visibility' => 'PRIVATE',
                'image_type' => 'DAMAGE_ASSESSMENT',
                'caption_ar' => 'تقييم داخلي',
            ], ['Accept' => 'application/json'])
            ->assertStatus(201)
            ->assertJsonPath('data.mime_type', 'image/png')
            ->assertJsonPath('data.visibility', 'PRIVATE')
            ->json('data');

        $privateId = $privateImage['id'];
        $privateRecord = FacilityImage::findOrFail($privateId);
        Storage::disk('facility_images')->assertExists($privateRecord->storage_path);
        $this->assertStringNotContainsString('..', $privateRecord->storage_path);

        // Unauthenticated cannot download private image via authenticated or public endpoint
        $this->flushHeaders();
        $this->get("/api/v1/facilities/{$facility->id}/images/{$privateId}/file")->assertStatus(401);
        $this->get("/api/v1/public/facilities/{$facility->id}/images/{$privateId}")->assertStatus(404);

        // Cross-facility IDOR on image file returns 404
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->get("/api/v1/facilities/{$otherFacility->id}/images/{$privateId}/file")
            ->assertStatus(404);

        // Authenticated user can retrieve private image bytes
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->get("/api/v1/facilities/{$facility->id}/images/{$privateId}/file")
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'image/png');

        // Upload valid PUBLIC image on published facility
        $validPublicFile = UploadedFile::fake()->createWithContent('front.png', $pngBytes);
        $publicImage = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->post("/api/v1/facilities/{$facility->id}/images", [
                'image' => $validPublicFile,
                'visibility' => 'PUBLIC',
                'image_type' => 'EXTERIOR',
                'is_primary' => true,
            ], ['Accept' => 'application/json'])
            ->assertStatus(201)
            ->json('data');

        $publicId = $publicImage['id'];
        $this->get("/api/v1/public/facilities/{$facility->id}/images/{$publicId}")
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'image/png');

        // Replace file deletes old stored file and persists new file
        $oldPath = FacilityImage::findOrFail($privateId)->storage_path;
        $replacementFile = UploadedFile::fake()->createWithContent('replacement.png', $pngBytes);
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->post("/api/v1/facilities/{$facility->id}/images/{$privateId}/replace", [
                'image' => $replacementFile,
            ], ['Accept' => 'application/json'])
            ->assertStatus(200);

        $newPath = FacilityImage::findOrFail($privateId)->storage_path;
        $this->assertNotSame($oldPath, $newPath);
        Storage::disk('facility_images')->assertMissing($oldPath);
        Storage::disk('facility_images')->assertExists($newPath);

        // MINISTRY_USER can update image visibility and metadata
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->putJson("/api/v1/facilities/{$facility->id}/images/{$privateId}", [
                'visibility' => 'PUBLIC',
                'caption_ar' => 'تحديث مستوى الظهور',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.visibility', 'PUBLIC');

        // MINISTRY_USER cannot delete facility image (403); file and record preserved
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->deleteJson("/api/v1/facilities/{$facility->id}/images/{$privateId}")
            ->assertStatus(403);
        Storage::disk('facility_images')->assertExists($newPath);

        // SYSTEM_ADMIN can delete image, removing DB row and stored file
        $this->withHeader('Authorization', 'Bearer '.$this->adminToken)
            ->deleteJson("/api/v1/facilities/{$facility->id}/images/{$privateId}")
            ->assertStatus(200);
        Storage::disk('facility_images')->assertMissing($newPath);
    }

    public function test_image_dimension_bounds_corrupt_files_and_failed_replacement_preservation(): void
    {
        Storage::fake('facility_images');

        $facility = $this->createFacility('KOSTI', 'IMG-DIM', HealthFacility::PUBLICATION_PUBLISHED);
        $validPng = base64_decode(self::VALID_1X1_PNG_BASE64, true);

        // 1. Valid image within dimensions succeeds
        $created = $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->post("/api/v1/facilities/{$facility->id}/images", [
                'image' => UploadedFile::fake()->createWithContent('valid.png', $validPng),
                'visibility' => 'PRIVATE',
                'image_type' => 'EXTERIOR',
            ], ['Accept' => 'application/json'])
            ->assertStatus(201)
            ->json('data');

        $imageId = $created['id'];
        $originalRecord = FacilityImage::findOrFail($imageId);
        $originalPath = $originalRecord->storage_path;
        $originalChecksum = $originalRecord->sha256_checksum;

        // 2. Width exceeding MAX_WIDTH_PX (4097 x 10) rejected
        $tooWidePng = $this->patchPngDimensions($validPng, 4097, 10);
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->post("/api/v1/facilities/{$facility->id}/images", [
                'image' => UploadedFile::fake()->createWithContent('wide.png', $tooWidePng),
                'visibility' => 'PRIVATE',
                'image_type' => 'EXTERIOR',
            ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['error' => ['details' => ['image']]]);

        // 3. Height exceeding MAX_HEIGHT_PX (10 x 4097) rejected
        $tooTallPng = $this->patchPngDimensions($validPng, 10, 4097);
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->post("/api/v1/facilities/{$facility->id}/images", [
                'image' => UploadedFile::fake()->createWithContent('tall.png', $tooTallPng),
                'visibility' => 'PRIVATE',
                'image_type' => 'EXTERIOR',
            ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['error' => ['details' => ['image']]]);

        // 4. Total pixels exceeding MAX_PIXELS (4000 x 4000 = 16,000,000 > 12,000,000) rejected
        $tooManyPixelsPng = $this->patchPngDimensions($validPng, 4000, 4000);
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->post("/api/v1/facilities/{$facility->id}/images", [
                'image' => UploadedFile::fake()->createWithContent('bomb.png', $tooManyPixelsPng),
                'visibility' => 'PRIVATE',
                'image_type' => 'EXTERIOR',
            ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['error' => ['details' => ['image']]]);

        // 5. Zero-dimension header (0 x 10) rejected
        $zeroDimPng = $this->patchPngDimensions($validPng, 0, 10);
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->post("/api/v1/facilities/{$facility->id}/images", [
                'image' => UploadedFile::fake()->createWithContent('zero.png', $zeroDimPng),
                'visibility' => 'PRIVATE',
                'image_type' => 'EXTERIOR',
            ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['error' => ['details' => ['image']]]);

        // 6. Corrupt/truncated PNG (missing IEND) rejected
        $truncatedPng = substr($validPng, 0, -16);
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->post("/api/v1/facilities/{$facility->id}/images", [
                'image' => UploadedFile::fake()->createWithContent('corrupt.png', $truncatedPng),
                'visibility' => 'PRIVATE',
                'image_type' => 'EXTERIOR',
            ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['error' => ['details' => ['image']]]);

        // 7. Failed replacement preserves original metadata and original stored file
        $this->withHeader('Authorization', 'Bearer '.$this->ministryToken)
            ->post("/api/v1/facilities/{$facility->id}/images/{$imageId}/replace", [
                'image' => UploadedFile::fake()->createWithContent('bomb-replace.png', $tooManyPixelsPng),
            ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['error' => ['details' => ['image']]]);

        $afterFailedReplace = FacilityImage::findOrFail($imageId);
        $this->assertSame($originalPath, $afterFailedReplace->storage_path);
        $this->assertSame($originalChecksum, $afterFailedReplace->sha256_checksum);
        $this->assertSame(1, $afterFailedReplace->width_px);
        $this->assertSame(1, $afterFailedReplace->height_px);
        Storage::disk('facility_images')->assertExists($originalPath);
    }

    private function patchPngDimensions(string $pngBytes, int $width, int $height): string
    {
        // PNG IHDR width is at offset 16 (4 bytes BE), height at offset 20 (4 bytes BE).
        $patched = substr($pngBytes, 0, 16)
            .pack('NN', $width, $height)
            .substr($pngBytes, 24);
        // Recompute IHDR CRC (chunk type + data = bytes 12..28, CRC at 29..32)
        $ihdrBody = substr($patched, 12, 17);
        $crc = pack('N', crc32($ihdrBody));

        return substr($patched, 0, 29).$crc.substr($patched, 33);
    }

    private function createFacility(
        string $localityCode,
        string $code,
        string $publicationStatus = HealthFacility::PUBLICATION_DRAFT
    ): HealthFacility {
        $locality = Locality::where('code', $localityCode)->firstOrFail();

        return HealthFacility::create([
            'code' => $code,
            'name_ar' => "منشأة {$code}",
            'name_en' => "Facility {$code}",
            'facility_type' => 'GENERAL_HOSPITAL',
            'ownership_type' => 'GOVERNMENT',
            'locality_id' => $locality->id,
            'operational_status' => 'ACTIVE',
            'is_emergency_24_7' => true,
            'total_beds' => 50,
            'icu_beds' => 5,
            'publication_status' => $publicationStatus,
            'published_at' => $publicationStatus === HealthFacility::PUBLICATION_PUBLISHED ? now() : null,
            'created_by_user_id' => $this->admin->id,
            'updated_by_user_id' => $this->admin->id,
        ]);
    }
}
