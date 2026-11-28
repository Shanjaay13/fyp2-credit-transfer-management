-- Column contract extracted from lecturer-provided comprumy_plo.sql - no account/student/result data.
CREATE TABLE students ("id" INTEGER PRIMARY KEY, "student_id" TEXT, "student_name" TEXT, "programme" TEXT, "created_at" TEXT, "updated_at" TEXT, "semester_id" TEXT);
CREATE TABLE results ("id" INTEGER PRIMARY KEY, "std_id" TEXT, "assessment_id" TEXT, "o_marks" TEXT, "w_marks" TEXT, "created_at" TEXT, "updated_at" TEXT);
CREATE TABLE modules ("id" INTEGER PRIMARY KEY, "lect_id" TEXT, "module_code" TEXT, "module_name" TEXT, "num_assessments" TEXT, "created_at" TEXT, "updated_at" TEXT, "semester_id" TEXT);
CREATE TABLE assessments ("id" INTEGER PRIMARY KEY, "module_id" TEXT, "assessment_name" TEXT, "weightage" TEXT, "is_final" TEXT, "created_at" TEXT, "updated_at" TEXT);
CREATE TABLE semesters ("id" INTEGER PRIMARY KEY, "name" TEXT, "created_at" TEXT, "updated_at" TEXT);
