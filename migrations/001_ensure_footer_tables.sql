-- Ensure optional footer tables exist in PostgreSQL
CREATE TABLE IF NOT EXISTS "footer_settings" (
  "setting_key" VARCHAR(80) PRIMARY KEY,
  "setting_value" TEXT DEFAULT NULL,
  "updated_at" TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS "footer_links" (
  "id" SERIAL PRIMARY KEY,
  "column_key" VARCHAR(40) NOT NULL,
  "label" VARCHAR(120) NOT NULL,
  "url" VARCHAR(255) NOT NULL,
  "icon" VARCHAR(60) DEFAULT NULL,
  "open_new_tab" SMALLINT DEFAULT 0,
  "sort_order" INTEGER DEFAULT 0,
  "is_active" SMALLINT DEFAULT 1,
  "created_at" TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS "footer_columns" (
  "id" SERIAL PRIMARY KEY,
  "column_key" VARCHAR(40) NOT NULL UNIQUE,
  "column_title" VARCHAR(120) NOT NULL,
  "column_type" VARCHAR(30) DEFAULT 'links',
  "sort_order" INTEGER DEFAULT 0,
  "is_active" SMALLINT DEFAULT 1
);
