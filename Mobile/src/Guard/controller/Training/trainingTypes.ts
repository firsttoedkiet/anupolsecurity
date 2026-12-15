/** สอดคล้องกับ API training (TrainingMobileController + Resources) */

export interface TrainingCourseSummary {
  id: number;
  code?: string;
  name: string;
  category?: string | null;
  status?: string;
}

export interface TrainingEnrollmentRow {
  id: number;
  training_course_id: number;
  status: string;
  /** จำนวนครั้งที่เริ่มสอบแล้ว — เทียบกับ course.max_attempts */
  attempts_used?: number;
  /** ครั้งสอบที่ยังทำไม่จบ — ให้กดทำต่อได้แม้ attempts_used ถึง max */
  in_progress_attempt_id?: number | null;
  expires_at?: string | null;
  course?: TrainingCourseSummary;
}

export interface TrainingCourseDetail {
  id: number;
  code?: string;
  name: string;
  description?: string | null;
  category?: string | null;
  category_label?: string | null;
  passing_score?: number;
  time_limit_minutes?: number | null;
  max_attempts?: number;
  require_content_complete_before_exam?: boolean;
  show_result_immediately?: boolean;
}

export interface TrainingContentRow {
  id: number;
  sort_order?: number;
  type: string;
  title?: string | null;
  body?: string | null;
  estimated_minutes?: number | null;
  media_url?: string | null;
  external_url?: string | null;
}

export interface TrainingExamQuestion {
  id: number;
  type: string;
  question_text: string;
  points: number;
  text_grading_mode?: string | null;
  options: { id: number; label: string; is_correct?: boolean | null }[];
}

export interface TrainingAttemptResult {
  id: number;
  attempt_no?: number;
  state?: string;
  score_percent?: number | null;
  score_awarded?: number | null;
  score_max?: number | null;
  passed?: boolean | null;
  started_at?: string | null;
  submitted_at?: string | null;
  time_spent_seconds?: number | null;
}

/** รายการครั้งที่สอบ (GET courses/:id/attempts) */
export type TrainingAttemptSummary = TrainingAttemptResult;
