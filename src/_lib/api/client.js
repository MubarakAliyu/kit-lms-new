import axios from "axios";
import { getSession } from "next-auth/react";

const API_URL =
  process.env.NEXT_PUBLIC_API_URL || "http://localhost:4000";

// Single shared axios instance. Every service in src/_lib/api/* imports this.
// In dev, requests are intercepted by MSW (browser worker for client calls,
// Node server for NextAuth's authorize() callback).
export const apiClient = axios.create({
  baseURL: API_URL,
  timeout: 8000,
});

// Automatically attach the JWT token to outgoing request headers in the browser environment
apiClient.interceptors.request.use(async (config) => {
  if (typeof window !== "undefined") {
    const session = await getSession();
    if (session?.accessToken) {
      config.headers.Authorization = `Bearer ${session.accessToken}`;
    }
  }
  return config;
});

// Retry once on a network error. Covers the brief race window when MSW is
// still booting in some flows and an early request would otherwise hit a
// non-existent backend.
apiClient.interceptors.response.use(
  (response) => response,
  async (error) => {
    if (error.response?.status === 401) {
      console.error(
        `[API 401 Unauthorized] Request URL: ${error.config?.url}\n` +
        `Error Message: ${error.response.data?.error || "Unknown error"}\n` +
        `Actual Reason: ${error.response.data?.reason || "No detail provided"}`
      );
    }
    const config = error.config;
    if (config && !config._retry && error.code === "ERR_NETWORK") {
      config._retry = true;
      await new Promise((resolve) => setTimeout(resolve, 500));
      return apiClient(config);
    }
    return Promise.reject(error);
  }
);
