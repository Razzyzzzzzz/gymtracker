export interface Exercise { id: number; user_id: number | null; name: string; muscle_group: string; equipment: string | null; instructions: string | null }
export interface SetRow { reps: number; weight_kg: number; rest_sec: number; completed: boolean }
export interface SessionExercise { exercise_id: number; name: string; sets: SetRow[] }
export interface Routine { id: number; name: string; notes: string | null; days: number[]; exercises: { exercise_id: number; name: string; muscle_group: string; target_sets: number; target_reps: number }[] }
export const MUSCLES = ['chest', 'back', 'shoulders', 'biceps', 'triceps', 'legs', 'abs', 'cardio'] as const
