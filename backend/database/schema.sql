CREATE DATABASE IF NOT EXISTS fittrack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE fittrack;
CREATE TABLE users(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,email VARCHAR(190) NOT NULL UNIQUE,password_hash VARCHAR(255) NOT NULL,name VARCHAR(100) NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE user_profiles(user_id INT UNSIGNED PRIMARY KEY,height_cm DECIMAL(5,1) NULL,birthdate DATE NULL,weight_unit ENUM('kg','lb') DEFAULT 'kg',length_unit ENUM('cm','in') DEFAULT 'cm',target_weight_kg DECIMAL(5,1) NULL,notifications TINYINT(1) DEFAULT 1,theme VARCHAR(10) DEFAULT 'dark',updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE exercises(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT UNSIGNED NULL,name VARCHAR(120) NOT NULL,muscle_group ENUM('chest','back','shoulders','biceps','triceps','legs','abs','cardio') NOT NULL,equipment VARCHAR(100) NULL,instructions TEXT NULL,image_path VARCHAR(255) NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX(user_id),INDEX(muscle_group),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE workout_routines(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT UNSIGNED NOT NULL,name VARCHAR(120) NOT NULL,notes TEXT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX(user_id),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE routine_exercises(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,routine_id INT UNSIGNED NOT NULL,exercise_id INT UNSIGNED NOT NULL,position SMALLINT NOT NULL DEFAULT 0,target_sets TINYINT NOT NULL DEFAULT 3,target_reps TINYINT NOT NULL DEFAULT 10,INDEX(routine_id),FOREIGN KEY(routine_id) REFERENCES workout_routines(id) ON DELETE CASCADE,FOREIGN KEY(exercise_id) REFERENCES exercises(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE workout_sessions(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT UNSIGNED NOT NULL,routine_id INT UNSIGNED NULL,client_uuid CHAR(36) NULL,name VARCHAR(120) NOT NULL,started_at DATETIME NOT NULL,finished_at DATETIME NULL,duration_sec INT UNSIGNED DEFAULT 0,notes TEXT NULL,UNIQUE(user_id,client_uuid),INDEX(user_id,started_at),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,FOREIGN KEY(routine_id) REFERENCES workout_routines(id) ON DELETE SET NULL) ENGINE=InnoDB;
CREATE TABLE workout_session_exercises(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,session_id INT UNSIGNED NOT NULL,exercise_id INT UNSIGNED NOT NULL,position SMALLINT NOT NULL DEFAULT 0,INDEX(session_id),FOREIGN KEY(session_id) REFERENCES workout_sessions(id) ON DELETE CASCADE,FOREIGN KEY(exercise_id) REFERENCES exercises(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE workout_sets(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,session_exercise_id INT UNSIGNED NOT NULL,set_number SMALLINT NOT NULL,reps SMALLINT NOT NULL DEFAULT 0,weight_kg DECIMAL(6,2) NOT NULL DEFAULT 0,rest_sec SMALLINT NOT NULL DEFAULT 60,completed TINYINT(1) NOT NULL DEFAULT 0,INDEX(session_exercise_id),FOREIGN KEY(session_exercise_id) REFERENCES workout_session_exercises(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE body_measurements(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT UNSIGNED NOT NULL,measured_on DATE NOT NULL,weight_kg DECIMAL(5,1) NULL,chest_cm DECIMAL(5,1) NULL,waist_cm DECIMAL(5,1) NULL,arms_cm DECIMAL(5,1) NULL,thigh_cm DECIMAL(5,1) NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX(user_id,measured_on),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE progress_photos(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT UNSIGNED NOT NULL,path VARCHAR(255) NOT NULL,taken_on DATE NOT NULL,note VARCHAR(255) NULL,INDEX(user_id),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE personal_records(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT UNSIGNED NOT NULL,exercise_id INT UNSIGNED NOT NULL,weight_kg DECIMAL(6,2) NOT NULL,reps SMALLINT NOT NULL,previous_weight_kg DECIMAL(6,2) NULL,achieved_on DATE NOT NULL,session_id INT UNSIGNED NULL,UNIQUE(user_id,exercise_id),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,FOREIGN KEY(exercise_id) REFERENCES exercises(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE fitness_goals(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT UNSIGNED NOT NULL,type ENUM('weight','strength','workouts','other') NOT NULL DEFAULT 'other',title VARCHAR(150) NOT NULL,target_value DECIMAL(8,2) NULL,current_value DECIMAL(8,2) NULL,completed TINYINT(1) DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX(user_id),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE workout_schedules(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT UNSIGNED NOT NULL,routine_id INT UNSIGNED NOT NULL,weekday TINYINT NOT NULL,reminder_time TIME NULL,UNIQUE(user_id,routine_id,weekday),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,FOREIGN KEY(routine_id) REFERENCES workout_routines(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE achievements(id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT UNSIGNED NOT NULL,code VARCHAR(40) NOT NULL,unlocked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,UNIQUE(user_id,code),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB;
INSERT INTO exercises(name,muscle_group,equipment,instructions) VALUES
('Barbell Bench Press','chest','Barbell, bench','Lower the bar to mid-chest, press up until arms lock out.'),
('Incline Dumbbell Press','chest','Dumbbells, incline bench','Press dumbbells up from upper chest on a 30 degree incline.'),
('Push-Up','chest','Bodyweight','Keep body straight, lower chest to floor, push back up.'),
('Deadlift','back','Barbell','Hinge at hips, flat back, drive through heels to stand tall.'),
('Pull-Up','back','Pull-up bar','Pull chin over bar, lower under control.'),
('Barbell Row','back','Barbell','Hinge forward, row bar to lower ribs.'),
('Overhead Press','shoulders','Barbell','Press bar from shoulders to overhead.'),
('Lateral Raise','shoulders','Dumbbells','Raise arms to shoulder height with slight elbow bend.'),
('Barbell Curl','biceps','Barbell','Curl bar up without swinging, lower slowly.'),
('Hammer Curl','biceps','Dumbbells','Curl with neutral grip.'),
('Triceps Pushdown','triceps','Cable','Keep elbows pinned, extend arms down.'),
('Skull Crusher','triceps','EZ bar','Lower bar to forehead, extend arms.'),
('Barbell Squat','legs','Barbell, rack','Bar on upper back, squat to parallel or below, stand up.'),
('Leg Press','legs','Machine','Press platform away, do not lock knees.'),
('Romanian Deadlift','legs','Barbell','Soft knees, push hips back, feel hamstring stretch.'),
('Plank','abs','Bodyweight','Hold a straight line on forearms and toes.'),
('Cable Crunch','abs','Cable','Crunch down, bringing ribs toward hips.'),
('Treadmill Run','cardio','Treadmill','Steady-pace running.'),
('Jump Rope','cardio','Rope','Light bounces on balls of feet.');
