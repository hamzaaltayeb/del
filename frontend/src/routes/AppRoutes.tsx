import React, { Suspense, lazy } from 'react';
import { Navigate, Route, Routes } from 'react-router-dom';
import { LoadingState } from '../components/LoadingState';
import { ProtectedRoute } from '../components/ProtectedRoute';
import { MainLayout } from '../layouts/MainLayout';

const HomePage = lazy(() => import('../features/home/HomePage'));
const FacilitiesPage = lazy(() => import('../features/facilities/FacilitiesPage'));
const FacilityDetailPage = lazy(() => import('../features/facilities/FacilityDetailPage'));
const LoginPage = lazy(() => import('../features/auth/LoginPage'));
const DashboardPage = lazy(() => import('../features/dashboard/DashboardPage'));
const ProfilePage = lazy(() => import('../features/profile/ProfilePage'));
const FacilitiesManagementPage = lazy(
  () => import('../features/admin/facilities/FacilitiesManagementPage')
);
const FacilityFormPage = lazy(() => import('../features/admin/facilities/FacilityFormPage'));
const FacilityDetailAdminPage = lazy(
  () => import('../features/admin/facilities/FacilityDetailAdminPage')
);
const StaffListPage = lazy(() => import('../features/admin/staff/StaffListPage'));
const AssignmentsPage = lazy(() => import('../features/admin/staff/AssignmentsPage'));
const PharmacyPage = lazy(() => import('../features/admin/phase3/PharmacyPage'));
const WarehousePage = lazy(() => import('../features/admin/phase3/WarehousePage'));
const LaboratoryPage = lazy(() => import('../features/admin/phase3/LaboratoryPage'));
const OxygenPage = lazy(() => import('../features/admin/phase3/OxygenPage'));

export const AppRoutes: React.FC = () => {
  return (
    <Suspense fallback={<LoadingState />}>
      <Routes>
        <Route element={<MainLayout />}>
          <Route path="/" element={<HomePage />} />
          <Route path="/facilities" element={<FacilitiesPage />} />
          <Route path="/facilities/:id" element={<FacilityDetailPage />} />
          <Route path="/login" element={<LoginPage />} />
          <Route
            path="/dashboard"
            element={
              <ProtectedRoute>
                <DashboardPage />
              </ProtectedRoute>
            }
          />
          <Route
            path="/dashboard/facilities"
            element={
              <ProtectedRoute>
                <FacilitiesManagementPage />
              </ProtectedRoute>
            }
          />
          <Route
            path="/dashboard/facilities/new"
            element={
              <ProtectedRoute>
                <FacilityFormPage />
              </ProtectedRoute>
            }
          />
          <Route
            path="/dashboard/facilities/:id"
            element={
              <ProtectedRoute>
                <FacilityDetailAdminPage />
              </ProtectedRoute>
            }
          />
          <Route
            path="/dashboard/facilities/:id/edit"
            element={
              <ProtectedRoute>
                <FacilityFormPage />
              </ProtectedRoute>
            }
          />
          <Route
            path="/dashboard/staff"
            element={
              <ProtectedRoute>
                <StaffListPage />
              </ProtectedRoute>
            }
          />
          <Route
            path="/dashboard/assignments"
            element={
              <ProtectedRoute>
                <AssignmentsPage />
              </ProtectedRoute>
            }
          />
          <Route
            path="/dashboard/pharmacy"
            element={
              <ProtectedRoute>
                <PharmacyPage />
              </ProtectedRoute>
            }
          />
          <Route
            path="/dashboard/warehouses"
            element={
              <ProtectedRoute>
                <WarehousePage />
              </ProtectedRoute>
            }
          />
          <Route
            path="/dashboard/laboratory"
            element={
              <ProtectedRoute>
                <LaboratoryPage />
              </ProtectedRoute>
            }
          />
          <Route
            path="/dashboard/oxygen"
            element={
              <ProtectedRoute>
                <OxygenPage />
              </ProtectedRoute>
            }
          />
          <Route
            path="/profile"
            element={
              <ProtectedRoute>
                <ProfilePage />
              </ProtectedRoute>
            }
          />
          <Route path="*" element={<Navigate to="/" replace />} />
        </Route>
      </Routes>
    </Suspense>
  );
};
