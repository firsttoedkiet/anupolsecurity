/** แปลง sub_site_index ให้เป็น number เสมอ (JSON/QR อาจส่งเป็น string) */
function normalizeSubSiteIndex(value: number | string): number {
  const n = Number(value);
  return Number.isFinite(n) ? n : 0;
}

/** นับครั้งตรวจต่อ sub_site_index ในไซต์ (กะเดียวกันจาก todayChecks) */
export function buildSpotCountsByIndex(
  checks: { client_location_id: number; sub_site_index: number | string }[],
  locationId: number,
  totalPoints: number
): Record<number, number> {
  const counts: Record<number, number> = {};
  for (let i = 0; i < totalPoints; i++) counts[i] = 0;
  checks.forEach((c) => {
    if (c.client_location_id === locationId) {
      const idx = normalizeSubSiteIndex(c.sub_site_index);
      counts[idx] = (counts[idx] ?? 0) + 1;
    }
  });
  return counts;
}

export function spotCheckMinMax(
  countsByIndex: Record<number, number>,
  totalPoints: number
): { min: number; max: number } {
  let min = Number.POSITIVE_INFINITY;
  let max = 0;
  for (let i = 0; i < totalPoints; i++) {
    const c = countsByIndex[i] ?? 0;
    min = Math.min(min, c);
    max = Math.max(max, c);
  }
  if (!Number.isFinite(min)) return { min: 0, max: 0 };
  return { min, max };
}

/**
 * อนุญาตตรวจจุดเมื่อ:
 * - จุดนี้นำรอบ (เคยตรวจแล้ว แต่ยังมีจุดอื่นค้าง) → นับเป็นรอบใหม่ของจุดนี้ (สลับยาม)
 * - จุดนี้ยังตามทันรอบปัจจุบัน (จำนวนครั้ง = min) → เติมจุดที่ค้างได้
 * - นอกนั้นใช้กฎเดิม: หลังบวก 1 แล้ว max−min ≤ 1
 */
export function canAllowSpotCheck(
  countsByIndex: Record<number, number>,
  subIndex: number,
  totalPoints: number
): boolean {
  if (totalPoints === 0) return true;
  const current = countsByIndex[subIndex] ?? 0;
  const { min, max } = spotCheckMinMax(countsByIndex, totalPoints);

  if (current > min && current === max) return true;
  if (current === min) return true;

  const newCount = current + 1;
  let minAfter = Number.POSITIVE_INFINITY;
  let maxAfter = 0;
  for (let idx = 0; idx < totalPoints; idx++) {
    const c = idx === subIndex ? newCount : (countsByIndex[idx] ?? 0);
    minAfter = Math.min(minAfter, c);
    maxAfter = Math.max(maxAfter, c);
  }
  return maxAfter - minAfter <= 1;
}

export interface SpotIndexName {
  sub_site_index: number;
  sub_site_name: string;
}

/** จุดที่ยังไม่ครบรอบปัจจุบัน (จำนวนครั้ง = min ขณะที่ max > min) — เลือกลำดับใกล้จุดที่กำลังสแกน */
export function findNearestPendingSpot(
  spots: SpotIndexName[],
  countsByIndex: Record<number, number>,
  totalPoints: number,
  nearSubIndex: number
): SpotIndexName | null {
  const { min, max } = spotCheckMinMax(countsByIndex, totalPoints);
  if (max <= min) return null;

  const pending = spots.filter((s) => (countsByIndex[s.sub_site_index] ?? 0) === min);
  if (pending.length === 0) return null;

  return pending.reduce((best, s) => {
    const d = Math.abs(s.sub_site_index - nearSubIndex);
    const bestD = Math.abs(best.sub_site_index - nearSubIndex);
    if (d < bestD) return s;
    if (d > bestD) return best;
    return s.sub_site_index < best.sub_site_index ? s : best;
  });
}

export interface SpotCheckConfirmWarning {
  title: string;
  summary: string;
  recommendedName?: string;
  recommendedOrder?: number;
}

/** ข้อความแจ้งเตือนในหน้ายืนยันตรวจจุด (แสดงค้างจนกว่าจะปิด modal) */
export function buildSpotCheckConfirmWarning(
  startingNewRound: boolean,
  nearestPending: SpotIndexName | null,
  scannedSubIndex: number,
  scannedName: string
): SpotCheckConfirmWarning | null {
  if (nearestPending && nearestPending.sub_site_index !== scannedSubIndex) {
    const order = nearestPending.sub_site_index + 1;
    return {
      title: startingNewRound ? "การตรวจนี้จะนับเป็นรอบใหม่" : "ยังมีจุดที่ยังไม่ครบรอบก่อน",
      summary: startingNewRound
        ? `จุด "${scannedName}" เคยตรวจในรอบก่อนแล้ว — การยืนยันครั้งนี้จะนับเป็นรอบใหม่ของจุดนี้`
        : "ยังมีจุดอื่นในรอบเดิมที่ยังไม่ได้ตรวจ — แนะนำให้ตรวจจุดที่ใกล้ลำดับก่อน",
      recommendedName: nearestPending.sub_site_name,
      recommendedOrder: order,
    };
  }
  if (startingNewRound) {
    return {
      title: "การตรวจนี้จะนับเป็นรอบใหม่",
      summary: `จุด "${scannedName}" จะถูกบันทึกเป็นรอบใหม่ของจุดนี้`,
    };
  }
  return null;
}

export function isStartingNewRoundAtSpot(
  countsByIndex: Record<number, number>,
  subIndex: number,
  totalPoints: number
): boolean {
  const current = countsByIndex[subIndex] ?? 0;
  const { min, max } = spotCheckMinMax(countsByIndex, totalPoints);
  return max > min && current > min && current === max;
}

export interface SpotRoundEntry<TCheck> {
  spot: SpotIndexName;
  check: TCheck | null;
  completed: boolean;
}

export interface SpotCheckRoundView<TCheck> {
  roundNumber: number;
  entries: SpotRoundEntry<TCheck>[];
  completedCount: number;
  totalSpots: number;
  isComplete: boolean;
  isInProgress: boolean;
}

/** จัดการตรวจแยกตามรอบ (ครั้งที่ 1, 2, … ต่อจุด เรียงตาม checked_at) */
export function buildSpotCheckRoundViews<
  TCheck extends {
    client_location_id: number;
    sub_site_index: number | string;
    checked_at: string;
  },
>(spots: SpotIndexName[], checks: TCheck[], locationId: number): SpotCheckRoundView<TCheck>[] {
  const totalSpots = spots.length;
  if (totalSpots === 0) return [];

  const checksByIndex = new Map<number, TCheck[]>();
  for (const spot of spots) {
    checksByIndex.set(normalizeSubSiteIndex(spot.sub_site_index), []);
  }
  checks
    .filter((c) => c.client_location_id === locationId)
    .forEach((c) => {
      const idx = normalizeSubSiteIndex(c.sub_site_index);
      const list = checksByIndex.get(idx);
      if (list) list.push(c);
    });
  checksByIndex.forEach((list, idx) => {
    list.sort((a, b) => new Date(a.checked_at).getTime() - new Date(b.checked_at).getTime());
    checksByIndex.set(idx, list);
  });

  const maxRounds = Math.max(0, ...Array.from(checksByIndex.values(), (list) => list.length));
  const roundCount = Math.max(1, maxRounds);

  const views: SpotCheckRoundView<TCheck>[] = [];
  for (let roundNumber = 1; roundNumber <= roundCount; roundNumber++) {
    const entries: SpotRoundEntry<TCheck>[] = spots.map((spot) => {
      const spotIdx = normalizeSubSiteIndex(spot.sub_site_index);
      const spotChecks = checksByIndex.get(spotIdx) ?? [];
      const check = spotChecks[roundNumber - 1] ?? null;
      return { spot, check, completed: check !== null };
    });
    const completedCount = entries.filter((e) => e.completed).length;
    views.push({
      roundNumber,
      entries,
      completedCount,
      totalSpots,
      isComplete: completedCount === totalSpots,
      isInProgress: false,
    });
  }

  const firstIncomplete = views.find((v) => !v.isComplete);
  if (firstIncomplete) {
    firstIncomplete.isInProgress = true;
  }

  return views;
}
