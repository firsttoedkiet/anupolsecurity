// HttpProvider.tsx - เพิ่ม debug
import axios from "axios";
import { HttpContext } from "./Context";
import { getWarehouseLang } from "../utils/warehouseI18n";

const __baseURL = import.meta.env.VITE_BASE;
const __path = import.meta.env.VITE_PATH;
const __host = import.meta.env.VITE_HOST;
const devMode = false  //true || false

const api = axios.create({
  baseURL: devMode ? __host : __path,
  // baseURL: __host, // ไว้ทดสอบ
  timeout: 50000,
  withCredentials: true,
  headers: {
    "Content-Type": "application/json",
    Accept: "application/json",
    "X-Requested-With": "XMLHttpRequest",
  },
});

function HttpProvider({ children }) {
  api.interceptors.request.use(
    async (config) => {
      const token = localStorage.getItem("accessToken");
      if (token) {
        config.headers.Authorization = `Bearer ${token}`;
      }
      config.headers["X-App-Lang"] = getWarehouseLang();
      return config;
    },
    (error) => {
      console.error("Request Interceptor Error:", error);
      return Promise.reject(error);
    }
  );

  api.interceptors.response.use(
    (response) => {
      return response;
    },
    (error) => {
      console.error("API Response Error:", {
        url: error.config?.url,
        status: error.response?.status,
        statusText: error.response?.statusText,
        message: error.message,
        responseData: error.response?.data,
      });

      // ถ้าเป็น 401 Unauthorized
      if (error.response?.status === 401) {
        console.warn("Token expired or invalid - clearing localStorage");
        localStorage.removeItem("accessToken");
        localStorage.removeItem("userRole");
      }

      return Promise.reject(error);
    }
  );


  // กรณี __path + path
  const __export = {
    Post: async (path: string, data: object) => {
      return api.post(devMode ? __path + path : path, data);
    },

    Get: async (path: string) => {
      return api.get(devMode ? __path + path : path);
    },

    Put: async (path: string, data: object) => {
      return api.put(devMode ? __path + path : path, data);
    },

    Patch: async (path: string) => {
      return api.patch(devMode ? __path + path : path);
    },

    Delete: async (path: string, data: object) => {
      return api.delete(devMode ? __path + path : path, {
        data: data,
      });
    },

    Picture: async (path: string) => {
      const response = await fetch(devMode ? __path + path : path);
      const blob = await response.blob();
      return blob;
    },

    DownloadFile: async (path: string) => {
      return api.get(devMode ? __path + path : path, {
        responseType: 'blob',
        headers: {
          'Accept': 'application/octet-stream',
        },
      });
    },

    PostForm: async (path: string, formData: FormData) => {
      return api.post(devMode ? __path + path : path, formData, {
        headers: {
          "Content-Type": "multipart/form-data",
        },
      });
    },

    PutForm: async (path: string, formData: FormData) => {
      return api.put(devMode ? __path + path : path, formData, {
        headers: {
          "Content-Type": "multipart/form-data",
        },
      });
    },

    ErrorResponse: (error: any) => {
      const message =
        error?.response?.data?.system_response?.message ||
        error?.response?.data?.message ||
        error?.message ||
        "เกิดข้อผิดพลาดไม่ทราบสาเหตุ";

      return message;
    },

    MessageResponse: (response: any) => {
      const message =
        response?.data?.system_response?.message ||
        response?.data?.message ||
        "ดำเนินการสำเร็จ";

      return message;
    },
  };

  return (
    <HttpContext.Provider value={__export}>{children}</HttpContext.Provider>
  );
}

export default HttpProvider;
