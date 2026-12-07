-- PravaChiBot MySQL install
SET NAMES utf8mb4;
SET time_zone = '+05:00';

CREATE TABLE IF NOT EXISTS bot_settings (
    key_name VARCHAR(100) PRIMARY KEY,
    value_json LONGTEXT NOT NULL,
    updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bot_stats (
    stat_key VARCHAR(100) PRIMARY KEY,
    value_json LONGTEXT NOT NULL,
    updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bot_admins (
    admin_id VARCHAR(32) PRIMARY KEY,
    created_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    id VARCHAR(32) PRIMARY KEY,
    name VARCHAR(255) NULL,
    username VARCHAR(255) NULL,
    lang VARCHAR(32) NULL,
    role VARCHAR(32) NOT NULL DEFAULT 'user',
    step VARCHAR(191) NOT NULL DEFAULT 'none',
    last_lesson_id VARCHAR(32) NULL,
    current_course_id VARCHAR(32) NULL,
    blocked_until VARCHAR(64) NULL,
    purchased_courses_json LONGTEXT NOT NULL,
    completed_lessons_json LONGTEXT NOT NULL,
    passed_tests_json LONGTEXT NOT NULL,
    completed_courses_json LONGTEXT NOT NULL,
    data_json LONGTEXT NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    INDEX idx_users_created_at (created_at),
    INDEX idx_users_current_course (current_course_id),
    INDEX idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS courses (
    id VARCHAR(32) PRIMARY KEY,
    name_uz VARCHAR(255) NOT NULL,
    name_uz_cyrl VARCHAR(255) NOT NULL,
    description_uz LONGTEXT NULL,
    description_uz_cyrl LONGTEXT NULL,
    price VARCHAR(64) NOT NULL,
    channel_id VARCHAR(64) NULL,
    channel_title VARCHAR(255) NULL,
    channel_username VARCHAR(255) NULL,
    invite_link TEXT NULL,
    status VARCHAR(32) NOT NULL DEFAULT 'active',
    data_json LONGTEXT NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    INDEX idx_courses_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lessons (
    id VARCHAR(32) PRIMARY KEY,
    course_id VARCHAR(32) NOT NULL,
    title_uz VARCHAR(255) NOT NULL,
    title_uz_cyrl VARCHAR(255) NOT NULL,
    content_uz LONGTEXT NULL,
    content_uz_cyrl LONGTEXT NULL,
    video_file_id VARCHAR(255) NULL,
    video_file_unique_id VARCHAR(255) NULL,
    lesson_order INT NOT NULL DEFAULT 0,
    data_json LONGTEXT NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    INDEX idx_lessons_course_order (course_id, lesson_order),
    INDEX idx_lessons_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tests (
    id VARCHAR(32) PRIMARY KEY,
    course_id VARCHAR(32) NOT NULL,
    lesson_id VARCHAR(32) NOT NULL,
    question_uz LONGTEXT NOT NULL,
    question_uz_cyrl LONGTEXT NOT NULL,
    options_uz_json LONGTEXT NOT NULL,
    options_uz_cyrl_json LONGTEXT NOT NULL,
    correct_index INT NOT NULL DEFAULT 0,
    image_file_id VARCHAR(255) NULL,
    data_json LONGTEXT NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    INDEX idx_tests_lesson (lesson_id),
    INDEX idx_tests_course (course_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
    id VARCHAR(32) PRIMARY KEY,
    user_id VARCHAR(32) NOT NULL,
    user_name VARCHAR(255) NULL,
    username VARCHAR(255) NULL,
    course_id VARCHAR(32) NOT NULL,
    course_name_uz VARCHAR(255) NULL,
    course_name_uz_cyrl VARCHAR(255) NULL,
    price VARCHAR(64) NULL,
    check_file_id VARCHAR(255) NULL,
    check_file_unique_id VARCHAR(255) NULL,
    status VARCHAR(32) NOT NULL,
    approved_by VARCHAR(32) NULL,
    rejected_by VARCHAR(32) NULL,
    created_at DATETIME NULL,
    approved_at DATETIME NULL,
    rejected_at DATETIME NULL,
    data_json LONGTEXT NULL,
    INDEX idx_payments_status_created (status, created_at),
    INDEX idx_payments_user (user_id),
    INDEX idx_payments_course (course_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS temp_data (
    user_id VARCHAR(32) PRIMARY KEY,
    data_json LONGTEXT NOT NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_requests (
    id VARCHAR(32) PRIMARY KEY,
    user_id VARCHAR(32) NOT NULL,
    status VARCHAR(32) NOT NULL,
    taken_by VARCHAR(32) NULL,
    created_at DATETIME NULL,
    answered_at DATETIME NULL,
    data_json LONGTEXT NULL,
    INDEX idx_support_status (status),
    INDEX idx_support_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_results (
    user_id VARCHAR(32) PRIMARY KEY,
    tests_json LONGTEXT NOT NULL,
    updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


REPLACE INTO bot_settings (key_name, value_json, updated_at) VALUES ('bot_enabled', 'true', '2026-04-12 00:00:00');
REPLACE INTO bot_settings (key_name, value_json, updated_at) VALUES ('bot_off_message', '"Bot vaqtincha ishlamayapti. Keyinroq qayta urinib ko''ring."', '2026-04-12 00:00:00');
REPLACE INTO bot_settings (key_name, value_json, updated_at) VALUES ('card_number', '"8600 0000 0000 0000"', '2026-04-12 00:00:00');
REPLACE INTO bot_settings (key_name, value_json, updated_at) VALUES ('card_holder', '"F.I.SH"', '2026-04-12 00:00:00');
REPLACE INTO bot_settings (key_name, value_json, updated_at) VALUES ('force_subscription', 'false', '2026-04-12 00:00:00');
REPLACE INTO bot_settings (key_name, value_json, updated_at) VALUES ('required_channels', '[]', '2026-04-12 00:00:00');
REPLACE INTO bot_settings (key_name, value_json, updated_at) VALUES ('test_enabled', 'true', '2026-04-12 00:00:00');
REPLACE INTO bot_settings (key_name, value_json, updated_at) VALUES ('questions_per_test', '1', '2026-04-12 00:00:00');
REPLACE INTO bot_settings (key_name, value_json, updated_at) VALUES ('passing_percent', '90', '2026-04-12 00:00:00');
REPLACE INTO bot_settings (key_name, value_json, updated_at) VALUES ('time_limit_minutes', '1', '2026-04-12 00:00:00');
REPLACE INTO bot_settings (key_name, value_json, updated_at) VALUES ('attempt_limit', '3', '2026-04-12 00:00:00');
REPLACE INTO bot_settings (key_name, value_json, updated_at) VALUES ('shuffle_questions', 'true', '2026-04-12 00:00:00');
REPLACE INTO bot_settings (key_name, value_json, updated_at) VALUES ('shuffle_options', 'true', '2026-04-12 00:00:00');
REPLACE INTO bot_settings (key_name, value_json, updated_at) VALUES ('show_detailed_results', 'true', '2026-04-12 00:00:00');
REPLACE INTO bot_settings (key_name, value_json, updated_at) VALUES ('lesson_delay_enabled', 'false', '2026-04-12 00:00:00');
REPLACE INTO bot_settings (key_name, value_json, updated_at) VALUES ('lesson_delay_minutes', '120', '2026-04-12 00:00:00');
REPLACE INTO bot_stats (stat_key, value_json, updated_at) VALUES ('users_count', '3', '2026-04-12 00:00:00');
REPLACE INTO bot_stats (stat_key, value_json, updated_at) VALUES ('payments_pending', '5', '2026-04-12 00:00:00');
REPLACE INTO bot_stats (stat_key, value_json, updated_at) VALUES ('payments_approved', '19', '2026-04-12 00:00:00');
REPLACE INTO bot_stats (stat_key, value_json, updated_at) VALUES ('payments_rejected', '2', '2026-04-12 00:00:00');
REPLACE INTO bot_stats (stat_key, value_json, updated_at) VALUES ('courses_completed', '0', '2026-04-12 00:00:00');
REPLACE INTO bot_admins (admin_id, created_at) VALUES ('5504324364', '2026-04-12 00:00:00');
REPLACE INTO bot_admins (admin_id, created_at) VALUES ('7526368544', '2026-04-12 00:00:00');
REPLACE INTO users (id,name,username,lang,role,step,last_lesson_id,current_course_id,blocked_until,purchased_courses_json,completed_lessons_json,passed_tests_json,completed_courses_json,data_json,created_at,updated_at) VALUES ('7527665344', 'Ramazonov', '', NULL, 'user', 'none', NULL, NULL, NULL, '[]', '[]', '[]', '[]', '{}', '2026-04-12 11:20:28', NULL);
REPLACE INTO users (id,name,username,lang,role,step,last_lesson_id,current_course_id,blocked_until,purchased_courses_json,completed_lessons_json,passed_tests_json,completed_courses_json,data_json,created_at,updated_at) VALUES ('7526368544', 'Ramazonov', 'Xudoynazar_222', 'uz_cyrl', 'user', 'admin_support_reply', '17758334123875', '17758039505939', NULL, '["17758039505939"]', '[]', '["17758040108880"]', '[]', '{}', '2026-04-12 03:53:16', NULL);
REPLACE INTO users (id,name,username,lang,role,step,last_lesson_id,current_course_id,blocked_until,purchased_courses_json,completed_lessons_json,passed_tests_json,completed_courses_json,data_json,created_at,updated_at) VALUES ('5504324364', 'Gaybullayev', 'Gaybull4yev', 'uz', 'admin', 'none', NULL, NULL, NULL, '[]', '[]', '[]', '[]', '{}', '2026-03-17 17:58:14', NULL);
REPLACE INTO courses (id,name_uz,name_uz_cyrl,description_uz,description_uz_cyrl,price,channel_id,channel_title,channel_username,invite_link,status,data_json,created_at,updated_at) VALUES ('17758039505939', 'kurs2', 'курс2', 'tavsif', 'тавсиф', '140000', -1003806034572, 'gd', NULL, 'https://t.me/+Ea4_sChW5B82OTJi', 'active', '{}', '2026-04-10 11:52:30', NULL);
REPLACE INTO lessons (id,course_id,title_uz,title_uz_cyrl,content_uz,content_uz_cyrl,video_file_id,video_file_unique_id,lesson_order,data_json,created_at,updated_at) VALUES ('17758335935719', '17758039505939', 'tahrirlangan dars', 'таҳрирланган дарс', 'tahrirlangan matn', 'таҳрирланган матн', 'BAACAgIAAxkBAAINNWnbTSEG0cti7JmY61QN0WJyGk8vAAJFiAACi-3ISpPFtQqwU75QOwQ', 'AgADRYgAAovtyEo', 2, '{"status": "active"}', '2026-04-10 20:06:33', '2026-04-12 12:43:30');
REPLACE INTO lessons (id,course_id,title_uz,title_uz_cyrl,content_uz,content_uz_cyrl,video_file_id,video_file_unique_id,lesson_order,data_json,created_at,updated_at) VALUES ('17758334123875', '17758039505939', 'salom', 'салом', 'salom salm', 'салом салм', 'BAACAgIAAxkBAAIKHGnZEUOzElMu2-lmH2nHrpV5s1J4AAI0kwAC4g6JStf7H_kuVxo7OwQ', 'AgADNJMAAuIOiUo', 1, '{"status": "active"}', '2026-04-10 20:03:32', NULL);
REPLACE INTO tests (id,course_id,lesson_id,question_uz,question_uz_cyrl,options_uz_json,options_uz_cyrl_json,correct_index,image_file_id,data_json,created_at,updated_at) VALUES ('17758372394992', '17758039505939', '17758335935719', 'tahrirlangan savol', 'таҳрирланган савол', '["togri", "noyugri", "n", "b"]', '["тогри", "ноюгри", "н", "б"]', 0, 'AgACAgIAAxkBAAINFmnbSugYz60Kf_TSqcqphGuYheyXAAJyGmsbriXhStoAAZjosbDdfAEAAwIAA3kAAzsE', '{}', '2026-04-10 21:07:19', '2026-04-12 12:34:19');
REPLACE INTO payments (id,user_id,user_name,username,course_id,course_name_uz,course_name_uz_cyrl,price,check_file_id,check_file_unique_id,status,approved_by,rejected_by,created_at,approved_at,rejected_at,data_json) VALUES ('17751172184437', 8302868943, '🇩🇪', '', '1775101572356', 'test1', 'тэст1', '100000', 'AgACAgIAAxkBAAIFaWnN-ll1BVDJk7_5QpeAyukIAAG9yAACwhRrG5rHcEo6GrvF1qUktAEAAwIAA3cAAzoE', 'AQADwhRrG5rHcEp8', 'pending', NULL, NULL, '2026-04-02 13:06:58', NULL, NULL, '{"admin_id": null}');
REPLACE INTO payments (id,user_id,user_name,username,course_id,course_name_uz,course_name_uz_cyrl,price,check_file_id,check_file_unique_id,status,approved_by,rejected_by,created_at,approved_at,rejected_at,data_json) VALUES ('17759748659209', 7527665344, 'Ramazonov', '', '1775101572356', 'test1', 'тэст1', '100000', 'AgACAgIAAxkBAAIM32nbOdEjnuip14avI8ZTfRLPSwuyAAIuE2sbjfPYStDK8ybTcMCdAQADAgADdwADOwQ', 'AQADLhNrG43z2Ep8', 'approved', 5504324364, NULL, '2026-04-12 11:21:05', '2026-04-12 12:03:46', NULL, '{}');
REPLACE INTO payments (id,user_id,user_name,username,course_id,course_name_uz,course_name_uz_cyrl,price,check_file_id,check_file_unique_id,status,approved_by,rejected_by,created_at,approved_at,rejected_at,data_json) VALUES ('17758337603873', 7526368544, 'Ramazonov', 'Xudoynazar_222', '17758039505939', 'kurs2', 'курс2', '140000', 'AgACAgIAAxkBAAIKXmnZEqCX9U2OYr1drq4FreQjG-lzAAJkFGsbdmLJSveS2Kvx7H3DAQADAgADeQADOwQ', 'AQADZBRrG3ZiyUp-', 'approved', 5504324364, NULL, '2026-04-10 20:09:20', '2026-04-10 20:09:31', NULL, '{}');
REPLACE INTO payments (id,user_id,user_name,username,course_id,course_name_uz,course_name_uz_cyrl,price,check_file_id,check_file_unique_id,status,approved_by,rejected_by,created_at,approved_at,rejected_at,data_json) VALUES ('17758049728588', 7526368544, 'Ramazonov', 'Xudoynazar_222', '17758039505939', 'kurs2', 'курс2', '140000', 'AgACAgIAAxkBAAIJYWnYn3BhWzQ-DNdImeSxh6vL7hVsAAIdEWsbdmLJStknLB6tKeK1AQADAgADeQADOwQ', 'AQADHRFrG3ZiyUp-', 'approved', 5504324364, NULL, '2026-04-10 12:09:32', '2026-04-10 12:09:39', NULL, '{}');
REPLACE INTO payments (id,user_id,user_name,username,course_id,course_name_uz,course_name_uz_cyrl,price,check_file_id,check_file_unique_id,status,approved_by,rejected_by,created_at,approved_at,rejected_at,data_json) VALUES ('17752917645527', 7526368544, 'Ramazonov', 'Xudoynazar_222', '1775101572356', 'test1', 'тэст1', '100000', 'AgACAgIAAxkBAAIGOmnQrOBhmHMqHdB6DANtUKSheiD8AAJkE2sbyCuJSiaCjrIdDxb2AQADAgADeQADOwQ', 'AQADZBNrG8griUp-', 'approved', NULL, NULL, '2026-04-04 13:36:04', '2026-04-04 13:36:11', NULL, '{"admin_id": 5504324364}');
REPLACE INTO payments (id,user_id,user_name,username,course_id,course_name_uz,course_name_uz_cyrl,price,check_file_id,check_file_unique_id,status,approved_by,rejected_by,created_at,approved_at,rejected_at,data_json) VALUES ('17751904302373', 7527665344, 'Ramazonov', '', '1775101572356', 'test1', 'тэст1', '100000', 'AgACAgIAAxkBAAIF1WnPQZ5fKPIVIKWRAAEXbMyDRcWwaQACbBZrG8DheUqIjBApOJNIOgEAAwIAA3cAAzoE', 'AQADbBZrG8DheUp8', 'approved', NULL, NULL, '2026-04-03 09:27:10', '2026-04-03 09:27:15', NULL, '{"admin_id": 5504324364}');
REPLACE INTO payments (id,user_id,user_name,username,course_id,course_name_uz,course_name_uz_cyrl,price,check_file_id,check_file_unique_id,status,approved_by,rejected_by,created_at,approved_at,rejected_at,data_json) VALUES ('17751065648218', 5504324364, 'Gaybullayev', 'Gaybull4yev', '1775101572356', 'test1', 'тэст1', '100000', 'AgACAgIAAxkBAAIFXGnN-gRb_nKKyPQJE197-nnJvZW9AAIVE2sbstZxSpPzgdO-5Yh4AQADAgADeQADOgQ', 'AQADFRNrG7LWcUp-', 'approved', NULL, NULL, '2026-04-02 10:09:24', '2026-04-02 10:09:27', NULL, '{"admin_id": 5504324364, "admin_note": null}');
REPLACE INTO payments (id,user_id,user_name,username,course_id,course_name_uz,course_name_uz_cyrl,price,check_file_id,check_file_unique_id,status,approved_by,rejected_by,created_at,approved_at,rejected_at,data_json) VALUES ('17751066497223', 8302868943, '🇩🇪', '', '1775101572356', 'test1', 'тэст1', '100000', 'AgACAgIAAxkBAAIFaWnN-ll1BVDJk7_5QpeAyukIAAG9yAACwhRrG5rHcEo6GrvF1qUktAEAAwIAA3cAAzoE', 'AQADwhRrG5rHcEp8', 'approved', NULL, NULL, '2026-04-02 10:10:49', '2026-04-02 10:11:38', NULL, '{"admin_id": 5504324364, "admin_note": null}');
REPLACE INTO payments (id,user_id,user_name,username,course_id,course_name_uz,course_name_uz_cyrl,price,check_file_id,check_file_unique_id,status,approved_by,rejected_by,created_at,approved_at,rejected_at,data_json) VALUES ('17758927292319', 7527665344, 'Ramazonov', '', '17758039505939', 'kurs2', 'курс2', '140000', 'AgACAgIAAxkBAAILZmnZ-OWoOPIEs--u0um_q6PGpg7SAAKEEWsbcgq4SswTp_xuY6NnAQADAgADdwADOwQ', 'AQADhBFrG3IKuEp8', 'pending', NULL, NULL, '2026-04-11 12:32:09', NULL, NULL, '{}');
REPLACE INTO payments (id,user_id,user_name,username,course_id,course_name_uz,course_name_uz_cyrl,price,check_file_id,check_file_unique_id,status,approved_by,rejected_by,created_at,approved_at,rejected_at,data_json) VALUES ('17754498741897', 7527665344, 'Ramazonov', '', '1775101572356', 'test1', 'тэст1', '100000', 'AgACAgIAAxkBAAIH-2nTNxJNj7yjhgpIUGehYg-GjOIqAAJsFmsbwOF5SoiMECk4k0g6AQADAgADdwADOwQ', 'AQADbBZrG8DheUp8', 'pending', NULL, NULL, '2026-04-06 09:31:14', NULL, NULL, '{"admin_id": null}');
REPLACE INTO payments (id,user_id,user_name,username,course_id,course_name_uz,course_name_uz_cyrl,price,check_file_id,check_file_unique_id,status,approved_by,rejected_by,created_at,approved_at,rejected_at,data_json) VALUES ('17751125341530', 8302868943, '🇩🇪', '', '1775101572356', 'test1', 'тэст1', '100000', 'AgACAgIAAxkBAAIFaWnN-ll1BVDJk7_5QpeAyukIAAG9yAACwhRrG5rHcEo6GrvF1qUktAEAAwIAA3cAAzoE', 'AQADwhRrG5rHcEp8', 'approved', NULL, NULL, '2026-04-02 11:48:54', '2026-04-02 11:49:00', NULL, '{"admin_id": 5504324364}');
REPLACE INTO payments (id,user_id,user_name,username,course_id,course_name_uz,course_name_uz_cyrl,price,check_file_id,check_file_unique_id,status,approved_by,rejected_by,created_at,approved_at,rejected_at,data_json) VALUES ('17759748553418', 7527665344, 'Ramazonov', '', '17758039505939', 'kurs2', 'курс2', '140000', 'AgACAgIAAxkBAAIM12nbOccbg5NJyWbgUeKnS9U0JuIPAAIsE2sbjfPYSqdhSVe-EXw2AQADAgADdwADOwQ', 'AQADLBNrG43z2Ep8', 'pending', NULL, NULL, '2026-04-12 11:20:55', NULL, NULL, '{}');
REPLACE INTO payments (id,user_id,user_name,username,course_id,course_name_uz,course_name_uz_cyrl,price,check_file_id,check_file_unique_id,status,approved_by,rejected_by,created_at,approved_at,rejected_at,data_json) VALUES ('17759444991116', 7526368544, 'Ramazonov', 'Xudoynazar_222', '17758039505939', 'kurs2', 'курс2', '140000', 'AgACAgIAAxkBAAILhGnawzNLoljuT85pnnU7-_RUzX7eAAJUGGsb8DrRSrtNv6_MiAPoAQADAgADeQADOwQ', 'AQADVBhrG_A60Up-', 'approved', 5504324364, NULL, '2026-04-12 02:54:59', '2026-04-12 02:55:02', NULL, '{}');
REPLACE INTO payments (id,user_id,user_name,username,course_id,course_name_uz,course_name_uz_cyrl,price,check_file_id,check_file_unique_id,status,approved_by,rejected_by,created_at,approved_at,rejected_at,data_json) VALUES ('17756609883439', 7527665344, 'Ramazonov', '', '1775101572356', 'test1', 'тэст1', '100000', 'AgACAgIAAxkBAAIIIGnWb7yiZSA3iV1U-cqZW6NznfA_AAIsF2sbd_2xSqw8vdmjdgZbAQADAgADdwADOwQ', 'AQADLBdrG3f9sUp8', 'pending', NULL, NULL, '2026-04-08 20:09:48', NULL, NULL, '{"admin_id": null}');
REPLACE INTO payments (id,user_id,user_name,username,course_id,course_name_uz,course_name_uz_cyrl,price,check_file_id,check_file_unique_id,status,approved_by,rejected_by,created_at,approved_at,rejected_at,data_json) VALUES ('17752834247936', 7526368544, 'Ramazonov', 'Xudoynazar_222', '1775101572356', 'test1', 'тэст1', '100000', 'AgACAgIAAxkBAAIGOmnQrOBhmHMqHdB6DANtUKSheiD8AAJkE2sbyCuJSiaCjrIdDxb2AQADAgADeQADOwQ', 'AQADZBNrG8griUp-', 'rejected', NULL, NULL, '2026-04-04 11:17:04', NULL, '2026-04-04 11:17:17', '{"admin_id": 5504324364}');
REPLACE INTO payments (id,user_id,user_name,username,course_id,course_name_uz,course_name_uz_cyrl,price,check_file_id,check_file_unique_id,status,approved_by,rejected_by,created_at,approved_at,rejected_at,data_json) VALUES ('17759480094486', 7526368544, 'Ramazonov', 'Xudoynazar_222', '17758039505939', 'kurs2', 'курс2', '140000', 'AgACAgIAAxkBAAILhGnawzNLoljuT85pnnU7-_RUzX7eAAJUGGsb8DrRSrtNv6_MiAPoAQADAgADeQADOwQ', 'AQADVBhrG_A60Up-', 'approved', 5504324364, NULL, '2026-04-12 03:53:29', '2026-04-12 03:53:37', NULL, '{}');
REPLACE INTO payments (id,user_id,user_name,username,course_id,course_name_uz,course_name_uz_cyrl,price,check_file_id,check_file_unique_id,status,approved_by,rejected_by,created_at,approved_at,rejected_at,data_json) VALUES ('17758042727426', 7526368544, 'Ramazonov', 'Xudoynazar_222', '17758039505939', 'kurs2', 'курс2', '140000', 'AgACAgIAAxkBAAIJYWnYn3BhWzQ-DNdImeSxh6vL7hVsAAIdEWsbdmLJStknLB6tKeK1AQADAgADeQADOwQ', 'AQADHRFrG3ZiyUp-', 'approved', 5504324364, NULL, '2026-04-10 11:57:52', '2026-04-10 11:58:00', NULL, '{}');
REPLACE INTO payments (id,user_id,user_name,username,course_id,course_name_uz,course_name_uz_cyrl,price,check_file_id,check_file_unique_id,status,approved_by,rejected_by,created_at,approved_at,rejected_at,data_json) VALUES ('17758178687251', 7527665344, 'Ramazonov', '', '1775101572356', 'test1', 'тэст1', '100000', 'AgACAgIAAxkBAAIJ9mnY1Iw1qgXsvfXL34TQR6WNTFM1AAIXFWsb69zBSs7p5XA8rfIUAQADAgADdwADOwQ', 'AQADFxVrG-vcwUp8', 'rejected', NULL, 5504324364, '2026-04-10 15:44:28', NULL, '2026-04-10 19:53:46', '{}');
REPLACE INTO payments (id,user_id,user_name,username,course_id,course_name_uz,course_name_uz_cyrl,price,check_file_id,check_file_unique_id,status,approved_by,rejected_by,created_at,approved_at,rejected_at,data_json) VALUES ('17752888117503', 7526368544, 'Ramazonov', 'Xudoynazar_222', '1775101572356', 'test1', 'тэст1', '100000', 'AgACAgIAAxkBAAIGOmnQrOBhmHMqHdB6DANtUKSheiD8AAJkE2sbyCuJSiaCjrIdDxb2AQADAgADeQADOwQ', 'AQADZBNrG8griUp-', 'approved', NULL, NULL, '2026-04-04 12:46:51', '2026-04-04 12:46:59', NULL, '{"admin_id": 5504324364}');
REPLACE INTO payments (id,user_id,user_name,username,course_id,course_name_uz,course_name_uz_cyrl,price,check_file_id,check_file_unique_id,status,approved_by,rejected_by,created_at,approved_at,rejected_at,data_json) VALUES ('17759450305406', 7526368544, 'Ramazonov', 'Xudoynazar_222', '17758039505939', 'kurs2', 'курс2', '140000', 'AgACAgIAAxkBAAILhGnawzNLoljuT85pnnU7-_RUzX7eAAJUGGsb8DrRSrtNv6_MiAPoAQADAgADeQADOwQ', 'AQADVBhrG_A60Up-', 'approved', 5504324364, NULL, '2026-04-12 03:03:50', '2026-04-12 03:03:54', NULL, '{}');
REPLACE INTO payments (id,user_id,user_name,username,course_id,course_name_uz,course_name_uz_cyrl,price,check_file_id,check_file_unique_id,status,approved_by,rejected_by,created_at,approved_at,rejected_at,data_json) VALUES ('17758161187353', 7526368544, 'Ramazonov', 'Xudoynazar_222', '17758039505939', 'kurs2', 'курс2', '140000', 'AgACAgIAAxkBAAIJ4GnYzbbaI-7BYjMEXVuIHRGgZ4ohAAIyEmsbdmLJSl7GA6OVG1eLAQADAgADeQADOwQ', 'AQADMhJrG3ZiyUp-', 'approved', 5504324364, NULL, '2026-04-10 15:15:18', '2026-04-10 15:15:34', NULL, '{}');
REPLACE INTO payments (id,user_id,user_name,username,course_id,course_name_uz,course_name_uz_cyrl,price,check_file_id,check_file_unique_id,status,approved_by,rejected_by,created_at,approved_at,rejected_at,data_json) VALUES ('17758389017636', 6687070745, 'Alisher', 'Aliyev_2829', '1775101572356', 'test1', 'тэст1', '100000', 'AgACAgIAAxkBAAIK_2nZJrSAOGS4M6Il-nkvUINIKR5JAAJoFGsbsnTJSs5FNSjOvbtRAQADAgADeAADOwQ', 'AQADaBRrG7J0yUp9', 'approved', 5504324364, NULL, '2026-04-10 21:35:01', '2026-04-10 21:35:07', NULL, '{}');
REPLACE INTO payments (id,user_id,user_name,username,course_id,course_name_uz,course_name_uz_cyrl,price,check_file_id,check_file_unique_id,status,approved_by,rejected_by,created_at,approved_at,rejected_at,data_json) VALUES ('17752881723460', 7526368544, 'Ramazonov', 'Xudoynazar_222', '1775101572356', 'test1', 'тэст1', '100000', 'AgACAgIAAxkBAAIGOmnQrOBhmHMqHdB6DANtUKSheiD8AAJkE2sbyCuJSiaCjrIdDxb2AQADAgADeQADOwQ', 'AQADZBNrG8griUp-', 'approved', NULL, NULL, '2026-04-04 12:36:12', '2026-04-04 12:36:22', NULL, '{"admin_id": 5504324364}');
REPLACE INTO payments (id,user_id,user_name,username,course_id,course_name_uz,course_name_uz_cyrl,price,check_file_id,check_file_unique_id,status,approved_by,rejected_by,created_at,approved_at,rejected_at,data_json) VALUES ('17752840447143', 7526368544, 'Ramazonov', 'Xudoynazar_222', '1775101572356', 'test1', 'тэст1', '100000', 'AgACAgIAAxkBAAIGOmnQrOBhmHMqHdB6DANtUKSheiD8AAJkE2sbyCuJSiaCjrIdDxb2AQADAgADeQADOwQ', 'AQADZBNrG8griUp-', 'approved', NULL, NULL, '2026-04-04 11:27:24', '2026-04-04 11:27:30', NULL, '{"admin_id": 5504324364}');
REPLACE INTO payments (id,user_id,user_name,username,course_id,course_name_uz,course_name_uz_cyrl,price,check_file_id,check_file_unique_id,status,approved_by,rejected_by,created_at,approved_at,rejected_at,data_json) VALUES ('17758370635845', 7526368544, 'Ramazonov', 'Xudoynazar_222', '17758039505939', 'kurs2', 'курс2', '140000', 'AgACAgIAAxkBAAIKXmnZEqCX9U2OYr1drq4FreQjG-lzAAJkFGsbdmLJSveS2Kvx7H3DAQADAgADeQADOwQ', 'AQADZBRrG3ZiyUp-', 'approved', 5504324364, NULL, '2026-04-10 21:04:23', '2026-04-10 21:04:30', NULL, '{}');
REPLACE INTO payments (id,user_id,user_name,username,course_id,course_name_uz,course_name_uz_cyrl,price,check_file_id,check_file_unique_id,status,approved_by,rejected_by,created_at,approved_at,rejected_at,data_json) VALUES ('17758927419275', 7527665344, 'Ramazonov', '', '1775101572356', 'test1', 'тэст1', '100000', 'AgACAgIAAxkBAAILZmnZ-OWoOPIEs--u0um_q6PGpg7SAAKEEWsbcgq4SswTp_xuY6NnAQADAgADdwADOwQ', 'AQADhBFrG3IKuEp8', 'approved', 5504324364, NULL, '2026-04-11 12:32:21', '2026-04-11 12:35:33', NULL, '{}');
REPLACE INTO temp_data (user_id,data_json,created_at,updated_at) VALUES ('6687070745', '[]', '2026-04-12 00:00:00', '2026-04-12 00:00:00');
REPLACE INTO temp_data (user_id,data_json,created_at,updated_at) VALUES ('7527665344', '[]', '2026-04-12 00:00:00', '2026-04-12 00:00:00');
REPLACE INTO temp_data (user_id,data_json,created_at,updated_at) VALUES ('7526368544', '{"support_target_user_id": 7526368544, "support_id": "17759908656647"}', '2026-04-12 00:00:00', '2026-04-12 00:00:00');
REPLACE INTO temp_data (user_id,data_json,created_at,updated_at) VALUES ('5504324364', '[]', '2026-04-12 00:00:00', '2026-04-12 00:00:00');
REPLACE INTO support_requests (id,user_id,status,taken_by,created_at,answered_at,data_json) VALUES ('17759908656647', 7526368544, 'taken', 7526368544, '2026-04-12 15:47:45', NULL, '{}');
REPLACE INTO user_results (user_id,tests_json,updated_at) VALUES ('6687070745', '[{"course_id": "1775101572356", "lesson_id": "17751170745321", "score": 0, "correct": 0, "total": 1, "passed": false, "timed_out": false, "created_at": "2026-04-10 21:37:09"}, {"course_id": "1775101572356", "lesson_id": "17751170745321", "score": 100, "correct": 1, "total": 1, "passed": true, "timed_out": false, "created_at": "2026-04-10 21:37:26"}]', '2026-04-12 00:00:00');
REPLACE INTO user_results (user_id,tests_json,updated_at) VALUES ('7526368544', '[{"course_id": "17758039505939", "lesson_id": "17758040108880", "score": 0, "correct": 0, "total": 1, "passed": false, "spent_seconds": 6, "created_at": "2026-04-10 11:58:37"}, {"course_id": "17758039505939", "lesson_id": "17758040108880", "score": 0, "correct": 0, "total": 1, "passed": false, "spent_seconds": 5, "created_at": "2026-04-10 12:13:32"}, {"course_id": "17758039505939", "lesson_id": "17758040108880", "score": 0, "correct": 0, "total": 1, "passed": false, "spent_seconds": 3, "created_at": "2026-04-10 12:14:55"}, {"course_id": "17758039505939", "lesson_id": "17758040108880", "score": 100, "correct": 1, "total": 1, "passed": true, "spent_seconds": 1290, "created_at": "2026-04-10 15:44:53"}, {"course_id": "17758039505939", "lesson_id": "17758040108880", "score": 0, "correct": 0, "total": 1, "passed": false, "spent_seconds": 11, "created_at": "2026-04-10 20:10:09"}, {"course_id": "17758039505939", "lesson_id": "17758040108880", "score": 0, "correct": 0, "total": 1, "passed": false, "spent_seconds": 2, "created_at": "2026-04-10 20:10:16"}, {"course_id": "17758039505939", "lesson_id": "17758040108880", "score": 0, "correct": 0, "total": 1, "passed": false, "spent_seconds": 2, "created_at": "2026-04-10 20:10:22"}, {"course_id": "17758039505939", "lesson_id": "17758040108880", "score": 0, "correct": 0, "total": 1, "passed": false, "spent_seconds": 5, "created_at": "2026-04-10 20:10:29"}, {"course_id": "17758039505939", "lesson_id": "17758040108880", "score": 0, "correct": 0, "total": 1, "passed": false, "spent_seconds": 4, "created_at": "2026-04-10 20:10:38"}, {"course_id": "17758039505939", "lesson_id": "17758040108880", "score": 0, "correct": 0, "total": 1, "passed": false, "spent_seconds": 8, "created_at": "2026-04-10 20:10:53"}, {"course_id": "17758039505939", "lesson_id": "17758040108880", "score": 0, "correct": 0, "total": 1, "passed": false, "spent_seconds": 2, "created_at": "2026-04-10 20:10:58"}, {"course_id": "17758039505939", "lesson_id": "17758040108880", "score": 0, "correct": 0, "total": 1, "passed": false, "spent_seconds": 4, "created_at": "2026-04-10 20:11:04"}, {"course_id": "17758039505939", "lesson_id": "17758040108880", "score": 100, "correct": 1, "total": 1, "passed": true, "spent_seconds": 3, "created_at": "2026-04-10 20:11:10"}, {"course_id": "17758039505939", "lesson_id": "17758334123875", "score": 100, "correct": 1, "total": 1, "passed": true, "timed_out": false, "spent_seconds": 8, "created_at": "2026-04-10 20:14:03"}, {"course_id": "17758039505939", "lesson_id": "17758040108880", "score": 100, "correct": 1, "total": 1, "passed": true, "timed_out": false, "created_at": "2026-04-10 21:04:54"}, {"course_id": "17758039505939", "lesson_id": "17758334123875", "score": 0, "correct": 0, "total": 1, "passed": false, "timed_out": false, "created_at": "2026-04-10 21:05:02"}, {"course_id": "17758039505939", "lesson_id": "17758334123875", "score": 0, "correct": 0, "total": 1, "passed": false, "timed_out": false, "created_at": "2026-04-10 21:05:07"}, {"course_id": "17758039505939", "lesson_id": "17758334123875", "score": 100, "correct": 1, "total": 1, "passed": true, "timed_out": false, "created_at": "2026-04-10 21:05:17"}, {"course_id": "17758039505939", "lesson_id": "17758335935719", "score": 100, "correct": 1, "total": 1, "passed": true, "timed_out": false, "created_at": "2026-04-10 21:07:30"}, {"course_id": "17758039505939", "lesson_id": "17758040108880", "score": 100, "correct": 1, "total": 1, "passed": true, "timed_out": false, "spent_seconds": 4, "created_at": "2026-04-12 02:55:28"}, {"course_id": "17758039505939", "lesson_id": "17758334123875", "score": 100, "correct": 1, "total": 1, "passed": true, "timed_out": false, "spent_seconds": 6, "created_at": "2026-04-12 02:55:45"}, {"course_id": "17758039505939", "lesson_id": "17758335935719", "score": 100, "correct": 1, "total": 1, "passed": true, "timed_out": false, "spent_seconds": 2, "created_at": "2026-04-12 02:55:56"}, {"course_id": "17758039505939", "lesson_id": "17758335935719", "score": 100, "correct": 1, "total": 1, "passed": true, "timed_out": false, "spent_seconds": 20, "created_at": "2026-04-12 03:52:16"}, {"course_id": "17758039505939", "lesson_id": "17758040108880", "score": 100, "correct": 1, "total": 1, "passed": true, "timed_out": false, "spent_seconds": 99, "created_at": "2026-04-12 03:55:37"}, {"course_id": "17758039505939", "lesson_id": "17758334123875", "score": 0, "correct": 0, "total": 1, "passed": false, "timed_out": true, "spent_seconds": 132, "created_at": "2026-04-12 04:26:12"}, {"course_id": "17758039505939", "lesson_id": "17758334123875", "score": 0, "correct": 0, "total": 1, "passed": false, "timed_out": false, "spent_seconds": 4, "created_at": "2026-04-12 04:26:32"}, {"course_id": "17758039505939", "lesson_id": "17758334123875", "score": 0, "correct": 0, "total": 1, "passed": false, "timed_out": false, "spent_seconds": 4, "created_at": "2026-04-12 04:26:40"}, {"course_id": "17758039505939", "lesson_id": "17758334123875", "score": 0, "correct": 0, "total": 1, "passed": false, "timed_out": false, "spent_seconds": 2, "created_at": "2026-04-12 04:27:04"}, {"course_id": "17758039505939", "lesson_id": "17758334123875", "score": 0, "correct": 0, "total": 1, "passed": false, "timed_out": false, "spent_seconds": 2, "created_at": "2026-04-12 04:27:08"}, {"course_id": "17758039505939", "lesson_id": "17758334123875", "score": 100, "correct": 1, "total": 1, "passed": true, "timed_out": false, "spent_seconds": 2, "created_at": "2026-04-12 04:27:12"}, {"course_id": "17758039505939", "lesson_id": "17758335935719", "score": 0, "correct": 0, "total": 1, "passed": false, "timed_out": true, "spent_seconds": 515, "created_at": "2026-04-12 04:35:55"}, {"course_id": "17758039505939", "lesson_id": "17758335935719", "score": 0, "correct": 0, "total": 1, "passed": false, "timed_out": false, "spent_seconds": 2, "created_at": "2026-04-12 04:36:05"}, {"course_id": "17758039505939", "lesson_id": "17758335935719", "score": 100, "correct": 1, "total": 1, "passed": true, "timed_out": false, "spent_seconds": 1, "created_at": "2026-04-12 04:36:19"}]', '2026-04-12 00:00:00');
REPLACE INTO user_results (user_id,tests_json,updated_at) VALUES ('5504324364', '[{"course_id": 1775101572356, "lesson_id": "17751170745321", "score": 0, "correct": 0, "total": 1, "passed": false, "spent_seconds": 2, "created_at": "2026-04-05 17:36:26"}, {"course_id": 1775101572356, "lesson_id": "17751170745321", "score": 100, "correct": 1, "total": 1, "passed": true, "spent_seconds": 560, "created_at": "2026-04-05 17:47:44"}]', '2026-04-12 00:00:00');
