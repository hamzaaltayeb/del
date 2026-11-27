import {
  DepartmentReference,
  DiagnosticTestReference,
  HealthStatus,
  IndicatorReference,
  LocalityReference,
  MedicineReference,
} from '../types/api';
import { apiRequest } from './apiClient';

export async function fetchHealthStatus(): Promise<HealthStatus> {
  const response = await apiRequest<HealthStatus>('/health', {
    skipAuth: true,
    retryOnUnauthorized: false,
  });
  return response.data;
}

export async function fetchLocalities(): Promise<LocalityReference[]> {
  const response = await apiRequest<LocalityReference[]>('/reference/localities', {
    skipAuth: true,
    retryOnUnauthorized: false,
  });
  return response.data;
}

export async function fetchDepartments(): Promise<DepartmentReference[]> {
  const response = await apiRequest<DepartmentReference[]>('/reference/departments', {
    skipAuth: true,
    retryOnUnauthorized: false,
  });
  return response.data;
}

export async function fetchIndicators(): Promise<IndicatorReference[]> {
  const response = await apiRequest<IndicatorReference[]>('/reference/indicators', {
    skipAuth: true,
    retryOnUnauthorized: false,
  });
  return response.data;
}

export async function fetchDiagnosticTests(): Promise<DiagnosticTestReference[]> {
  const response = await apiRequest<DiagnosticTestReference[]>('/reference/diagnostic-tests', {
    skipAuth: true,
    retryOnUnauthorized: false,
  });
  return response.data;
}

export async function fetchMedicines(): Promise<MedicineReference[]> {
  const response = await apiRequest<MedicineReference[]>('/reference/medicines', {
    skipAuth: true,
    retryOnUnauthorized: false,
  });
  return response.data;
}
