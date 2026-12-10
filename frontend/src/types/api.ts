export interface ApiResponse<T> { success: boolean; message: string; data: T }
export interface HealthData { application: string; status: "healthy" }
