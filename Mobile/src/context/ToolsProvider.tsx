import { ToolsContext } from "./Context";
import * as xlsx from "@e965/xlsx";

function ToolsProvider({ children }: { children: React.ReactNode }) {
  function getDaysInYear(year) {
    return new Date(year, 1, 29).getMonth() === 1 ? 366 : 365;
  }

  const __export = {
    isDate: (dateString: any) => {
      const date = new Date(dateString);
      return !isNaN(date.getTime());
    },
    toFloat: (amount: any) => {
      if (isNaN(amount)) return "฿0.00";
      return Number(amount).toLocaleString("th-TH", {
        minimumFractionDigits: 2,
      });
    },
    toTHB: (amount: any) => {
      if (isNaN(amount)) return "฿0.00";
      return Number(amount).toLocaleString("th-TH", {
        style: "currency",
        currency: "THB",
      });
    },
    toDate: (isoDateString: any, option: number = 0, timezone: string) => {
      if (!isoDateString) return "N/A";

      const dateObject = new Date(isoDateString);
      if (isNaN(dateObject.getTime())) return "N/A";

      const options: any = {
        day: option === 9 ? undefined : "2-digit",
        month: option === 1 ? "long" : "short",
        year: option === 9 ? undefined : "numeric",
        hour: option === 0 ? "2-digit" : undefined,
        minute: option === 0 ? "2-digit" : undefined,
        timeZone: timezone == 'th' ? "Asia/Bangkok" : "UTC",
      };

      const formatter = new Intl.DateTimeFormat("th-TH", options);
      return formatter.format(dateObject);
    },
    getDayName(dateString: string) {
      const days = ['อาทิตย์', 'จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์'];
      const date = new Date(dateString);
      return `วัน${days[date.getDay()]}`;
    },
    calculateTimeLeft(expirationDate: number) {
      const now = new Date().getTime();
      const difference = expirationDate - now;

      let timeLeft = {};
      if (difference > 0) {
        timeLeft = {
          hours: Math.floor((difference / (1000 * 60 * 60)) % 24),
          minutes: Math.floor((difference / 1000 / 60) % 60),
          seconds: Math.floor((difference / 1000) % 60),
        };
      } else {
        timeLeft = { hours: 0, minutes: 0, seconds: 0 };
      }

      return timeLeft;
    },
    getFormattedDateTime: () => {
      const now = new Date();
      const date = now.toLocaleDateString("th-TH", {
        day: "numeric",
        month: "long",
        year: "numeric",
      });
      const time = now
        .toLocaleTimeString("th-TH", {
          hour: "2-digit",
          minute: "2-digit",
          hour12: false,
        })
        .replace(":", ".");
      return `${date} | ${time} น.`;
    },
    formatThaiDate: (dateStr: string | null) => {
      if (!dateStr) return "-";
      const date = new Date(dateStr);
      if (isNaN(date.getTime())) return "-";
      
      const thaiMonths = [
        "ม.ค.", "ก.พ.", "มี.ค.", "เม.ย.", "พ.ค.", "มิ.ย.",
        "ก.ค.", "ส.ค.", "ก.ย.", "ต.ค.", "พ.ย.", "ธ.ค."
      ];
      
      const day = date.getDate();
      const month = thaiMonths[date.getMonth()];
      const year = date.getFullYear() + 543; // แปลงเป็น พ.ศ.
      return `วันที่ ${day} ${month} ${year}`;
    },
    calcurateAge: (birthDate: string) => {
      // แปลงวันเกิดเป็นวินาที
      const birthTimestamp = new Date(birthDate).getTime();

      // แปลง timestamp ปัจจุบัน
      const currentTimestamp = Date.now();

      // หาความแตกต่างของ timestamp ปัจจุบันและ timestamp วันเกิด (ในหน่วยมิลลิวินาที)
      const differenceInMilliseconds = currentTimestamp - birthTimestamp;

      // แปลงจำนวนมิลลิวินาทีเป็นปี
      const millisecondsPerYear = 1000 * 60 * 60 * 24 * 365.25;
      const age = Math.floor(differenceInMilliseconds / millisecondsPerYear);
      if (isNaN(age)) return 0;
      return age;
    },
    NumberToThaiWords: (number: number) => {
      const words = [
        "",
        "หนึ่ง",
        "สอง",
        "สาม",
        "สี่",
        "ห้า",
        "หก",
        "เจ็ด",
        "แปด",
        "เก้า",
      ];
      const positions = ["", "สิบ", "ร้อย", "พัน", "หมื่น", "แสน", "ล้าน"];

      const integerPart = Math.floor(number);
      const decimalPart = Math.round((number - integerPart) * 100);

      const integerArray = [...integerPart.toString()].reverse();
      let integerResult = "";

      // ส่วนเติมที่เป็นจำนวนเต็ม
      for (let i = 0; i < integerArray.length; i++) {
        const digit = parseInt(integerArray[i]);
        if (digit !== 0) {
          if (digit === 2 && i === 1)
            integerResult = "ยี่" + positions[i] + integerResult;
          else integerResult = words[digit] + positions[i] + integerResult;
        }
      }

      let decimalResult = "";
      // ส่วนทศนิยม
      if (decimalPart > 0) {
        const decimalArray = [...decimalPart.toString()];
        for (let i = 0; i < decimalArray.length; i++) {
          const digit = parseInt(decimalArray[i]);
          decimalResult += words[digit];
        }
        decimalResult = "จุด" + decimalResult;
      }

      let result = integerResult + "บาท";
      if (integerResult === "") result = "";
      if (decimalResult !== "") {
        result += decimalResult;
      }
      return result;
    },
    parseExcelToObject: async (file: File): Promise<any[]> => {
      return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = (event) => {
          if (!event.target) {
            reject("Failed to read file");
            return;
          }

          const data = event.target.result;
          const workbook = xlsx.read(data, {
            type: "binary",
            cellText: false,
            cellDates: true,
          });
          const sheetName = workbook.SheetNames[0];
          const worksheet = workbook.Sheets[sheetName];
          const jsonData = xlsx.utils.sheet_to_json(worksheet, {
            header: 1,
            raw: false,
            dateNF: "yyyy-mm-dd",
          });

          if (jsonData.length < 2) {
            reject("No data found in the Excel file");
            return;
          }

          const headers: string[] = jsonData[0] as string[];
          const parsedData = jsonData.slice(1).map((row: any) => {
            const rowData: any = {};
            headers.forEach((header: string, index: number) => {
              rowData[header] = row[index];
            });
            return rowData;
          });

          resolve(parsedData);
        };

        reader.onerror = (error) => {
          reject(error);
        };

        reader.readAsBinaryString(file);
      });
    },
    Download_Report: async (title: string, fields: any[], data: any[]) => {
      const dataList = [fields, ...data];
      const fileName = `${title}.xlsx`;
      const ws = xlsx.utils.json_to_sheet(dataList, { skipHeader: true });

      const wb = xlsx.utils.book_new();

      // คำนวณความกว้างของคอลัมน์อัตโนมัติ
      const maxLengths = dataList[0].map((_, colIndex) =>
        Math.max(
          ...dataList.map((row) => row[colIndex]?.toString().length || 0)
        )
      );
      const columnWidths = maxLengths.map((length) => ({ wch: length + 2 })); // เพิ่มความกว้างเผื่อเล็กน้อย

      ws["!cols"] = columnWidths;

      xlsx.utils.book_append_sheet(wb, ws, "Sheet1");
      xlsx.writeFile(wb, fileName);
    },
  };

  return (
    <ToolsContext.Provider value={__export}>{children}</ToolsContext.Provider>
  );
}

export default ToolsProvider;
