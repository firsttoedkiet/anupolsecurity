process.env.TZ = "Asia/Bangkok";
require("dotenv").config();

const cron = require("node-cron");
const axios = require("axios");

const DEBUG = process.env.DEBUG === "true" || true;
// PHP-FPM (anupolsecurity) has no HTTP — internal API must go through nginx
const INTERNAL_BASE_URL =
  process.env.LARAVEL_INTERNAL_BASE_URL || "http://anupolsecurity-nginx/api/internal";
const DEFAULT_TIMEOUT_MS = Number(process.env.REQUEST_TIMEOUT_MS || 120000);
let isRunning = false;
let isReminderRunning = false;
let isLateAbsentNotifyRunning = false;
let isDatabaseBackupRunning = false;
let isMarketingAlertsRunning = false;
let isExecutiveDigestRunning = false;
let isDelegationSyncRunning = false;

async function callInternal(endpoint, body = {}, timeout = DEFAULT_TIMEOUT_MS) {
  const url = `${INTERNAL_BASE_URL}/${endpoint}`;

  try {
    if (DEBUG) console.log(`Calling: ${url}`);

    const response = await axios.post(url, body, {
      timeout,
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
        "X-Internal-Token": process.env.INTERNAL_API_TOKEN || "",
      },
    });

    if (DEBUG) console.log(`Response from ${endpoint}:`, response.data);
    return response.data;
  } catch (error) {
    const code = error && error.code;
    const status = error && error.response && error.response.status;

    if (code === "ECONNREFUSED") {
      console.error(`Cannot connect to API at ${url}`);
      console.error(
        `   Check that the PHP app container is running and reachable on the same docker network.`
      );
    } else if (status === 404) {
      console.error(`API endpoint not found (404): ${url}`);
    } else if (error && error.response) {
      console.error(`API Error: ${status}`, error.response.data);
    } else {
      console.error(
        `Unexpected error calling ${url}:`,
        error && error.message ? error.message : error
      );
    }

    throw error;
  }
}

cron.schedule(
  "* * * * *",
  async () => {
    if (isRunning) {
      if (DEBUG) {
        const now = new Date().toLocaleString("en-US", {
          timeZone: "Asia/Bangkok",
        });
        console.log(`[${now}] Previous run still in progress - skipping`);
      }
      return;
    }
    isRunning = true;
    const now = new Date().toLocaleString("en-US", {
      timeZone: "Asia/Bangkok",
    });
    if (DEBUG) console.log(`[${now}] Scheduler tick`);
    try {
      await callInternal("health");
    } catch (e) {
      // already logged
    } finally {
      isRunning = false;
    }
  },
  { scheduled: true, timezone: "Asia/Bangkok" }
);

cron.schedule(
  "* * * * *",
  async () => {
    if (isReminderRunning) {
      if (DEBUG) console.log("Attendance reminder: previous run still in progress - skipping");
      return;
    }
    isReminderRunning = true;
    try {
      const data = await callInternal("attendance-reminder");
      if (data && data.reminders_sent > 0) {
        if (DEBUG) console.log(`Attendance reminder: sent ${data.reminders_sent}`);
      }
    } catch (e) {
      // already logged
    } finally {
      isReminderRunning = false;
    }
  },
  { scheduled: true, timezone: "Asia/Bangkok" }
);

cron.schedule(
  "* * * * *",
  async () => {
    if (isLateAbsentNotifyRunning) {
      if (DEBUG) console.log("Late/absent notify: previous run still in progress - skipping");
      return;
    }
    isLateAbsentNotifyRunning = true;
    try {
      await callInternal("late-absent-notify");
      if (DEBUG) console.log("Late/absent notify: completed");
    } catch (e) {
      // already logged
    } finally {
      isLateAbsentNotifyRunning = false;
    }
  },
  { scheduled: true, timezone: "Asia/Bangkok" }
);

cron.schedule(
  "0 2 * * *",
  async () => {
    if (isDatabaseBackupRunning) {
      console.log("Database backup: previous run still in progress - skipping");
      return;
    }
    isDatabaseBackupRunning = true;
    const now = new Date().toLocaleString("en-US", { timeZone: "Asia/Bangkok" });
    console.log(`[${now}] Database backup started`);
    try {
      const data = await callInternal("database-backup", {}, 3600000);
      console.log("Database backup completed:", data);
    } catch (e) {
      // already logged
    } finally {
      isDatabaseBackupRunning = false;
    }
  },
  { scheduled: true, timezone: "Asia/Bangkok" }
);

cron.schedule(
  "0 8 * * *",
  async () => {
    if (isMarketingAlertsRunning) {
      console.log("Marketing followup alerts: previous run still in progress - skipping");
      return;
    }
    isMarketingAlertsRunning = true;
    const now = new Date().toLocaleString("en-US", { timeZone: "Asia/Bangkok" });
    console.log(`[${now}] Marketing followup alerts started`);
    try {
      const data = await callInternal("marketing-followup-alerts");
      console.log("Marketing followup alerts completed:", data);
    } catch (e) {
      // already logged
    } finally {
      isMarketingAlertsRunning = false;
    }
  },
  { scheduled: true, timezone: "Asia/Bangkok" }
);

cron.schedule(
  "0 9 * * *",
  async () => {
    if (isExecutiveDigestRunning) return;
    isExecutiveDigestRunning = true;
    try {
      const data = await callInternal("executive-line-digest");
      console.log("Executive LINE digest completed:", data);
    } catch (e) {
      // already logged
    } finally {
      isExecutiveDigestRunning = false;
    }
  },
  { scheduled: true, timezone: "Asia/Bangkok" }
);

cron.schedule(
  "*/5 * * * *",
  async () => {
    if (isDelegationSyncRunning) return;
    isDelegationSyncRunning = true;
    try {
      await callInternal("sync-role-delegations");
    } catch (e) {
      // already logged
    } finally {
      isDelegationSyncRunning = false;
    }
  },
  { scheduled: true, timezone: "Asia/Bangkok" }
);

console.log("Node Scheduler started");
console.log("Timezone: Asia/Bangkok");
console.log("API Base URL:", INTERNAL_BASE_URL);
console.log("Debug:", DEBUG ? "ON" : "OFF");
console.log("Scheduled: database-backup daily at 02:00 (Asia/Bangkok)");
console.log("Scheduled: marketing-followup-alerts daily at 08:00 (Asia/Bangkok)");
console.log("Scheduled: executive-line-digest daily at 09:00 (Asia/Bangkok)");
console.log("Scheduled: sync-role-delegations every 5 minutes");
