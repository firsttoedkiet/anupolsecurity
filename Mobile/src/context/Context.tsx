import { createContext, useContext } from "react";

export interface AuthType {
  status: boolean;
  role?: string;
  user?: {
    id?: number;
    name?: string;
    email?: string;
    profile_image?: string | null;
    company_id?: number;
    department_id?: number;
    [key: string]: any;
  };
}


interface ImageType {
  preview: string;
  data: File | null;
  name: string;
}

export interface RouteType {
  id: number;
  name: string;
  name_th: string;
  path: string;
  link: string;
  type: string;
  index: number;
  icon: string;
  component: string;
  details: string;
}


export interface ContextValueType {
  ThemePrimary: string;
  setThemePrimary: React.Dispatch<React.SetStateAction<string>>;
  darkMode: boolean;
  setDarkMode: (value: boolean) => void;
  auth: any;
  setAuth: React.Dispatch<React.SetStateAction<AuthType>>;
  updateAuthUser: (updatedFields: Partial<AuthType["user"]>) => void;
  config: {
    tel: string;
    tax_id: string;
    address: string;
  };
  setConfig: React.Dispatch<
    React.SetStateAction<{
      tel: string;
      tax_id: string;
      address: string;
    }>
  >;
  logo: ImageType;
  setLogo: React.Dispatch<React.SetStateAction<ImageType>>;
  component: any[]; // ปรับให้เป็นประเภทข้อมูลที่ถูกต้องตามที่คุณใช้
  setComponent: React.Dispatch<React.SetStateAction<any[]>>; // ปรับให้เป็นประเภทข้อมูลที่ถูกต้องตามที่คุณใช้
  dataRoute: RouteType[]; // ปรับให้เป็นประเภทข้อมูลที่ถูกต้องตามที่คุณใช้
  setRoute: React.Dispatch<React.SetStateAction<any[]>>;
  AddAlert: (msg: string, variant?: string, durationMs?: number) => void;
  lang: string;
  setLanguage: React.Dispatch<React.SetStateAction<string>>;
  useLang: (a: string, b?: string) => string;
  privacy: { version: string; message: string };
  setPrivacy: React.Dispatch<React.SetStateAction<any>>;
  authLoading: boolean;
  setAuthLoading: React.Dispatch<React.SetStateAction<boolean>>;
}

export const MainContext = createContext<ContextValueType>({
  ThemePrimary: "#071251",
  setThemePrimary: () => {},
  darkMode: false,
  setDarkMode: () => {},
  auth: {},
  setAuth: () => {},
  updateAuthUser: () => {},
  config: {
    tel: "",
    tax_id: "",
    address: "",
  },
  setConfig: () => {},
  logo: {
    preview: "",
    data: null,
    name: "",
  },
  setLogo: () => {},
  component: [],
  setComponent: () => {},
  dataRoute: [],

  setRoute: () => [],
  AddAlert: () => {},
  lang: "th",
  setLanguage: () => {},
  useLang(a, b) {
    return a;
  },
  privacy: {
    version: "0.0",
    message: "",
  },
  setPrivacy: () => {},
  authLoading: true,
  setAuthLoading: () => {},
});

export interface HttpContextInterface {
  Get: (path: string) => Promise<any>;
  Post: (path: string, data: object) => Promise<any>;
  Put: (path: string, data: object) => Promise<any>;
  Patch: (path: string) => Promise<any>;
  Delete: (path: string, data: object) => Promise<any>;
  Picture: (path: string) => Promise<any>;
  DownloadFile: (path: string) => Promise<any>;
  PostForm: (path: string, formData: FormData) => Promise<any>;
  PutForm: (path: string, formData: FormData) => Promise<any>;
  ErrorResponse: (error: any) => any;
  MessageResponse: (Response: any) => any;
}

export const HttpContext = createContext<HttpContextInterface>({
  Get: () => Promise.resolve(undefined),
  Post: () => Promise.resolve(undefined),
  Put: () => Promise.resolve(undefined),
  Patch: () => Promise.resolve(undefined),
  Delete: () => Promise.resolve(undefined),
  Picture: () => Promise.resolve(undefined),
  DownloadFile: () => Promise.resolve(undefined),
  PostForm: () => Promise.resolve(undefined),
  PutForm: () => Promise.resolve(undefined),
  ErrorResponse: (error: any) => {
    if (error?.response?.data?.system_response?.message) {
      return error.response.data.system_response.message;
    } else if (error?.message) {
      return error.message;
    }
    return "เกิดข้อผิดพลาดไม่ทราบสาเหตุ (Unknown error)";
  },

  MessageResponse: (response: any) => {
    if (response?.data?.system_response?.message) {
      return response.data.system_response.message;
    }
    return "ดำเนินการสำเร็จ";
  },
});

interface ToolsContextType {
  isDate: (dateString: any) => boolean;
  toFloat: (amount: any) => string;
  toTHB: (amount: any) => string;
  toDate: (isoDateString: any, option?: number, timezone?: string) => string;
  getDayName: (dateString: string) => string;
  parseExcelToObject: (file: File) => Promise<any[]>;
  Download_Report: (title: string, fields: any[], data: any[]) => Promise<void>;
  calcurateAge: (birthDate: string) => number;
  NumberToThaiWords: (number: number) => string;
  calculateTimeLeft: (expirationDate: number) => object;
  getFormattedDateTime: () => string;
  formatThaiDate: (dateStr: string | null) => string;
}
export const ToolsContext = createContext<ToolsContextType | undefined>(
  undefined
);
