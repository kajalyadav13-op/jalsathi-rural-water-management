-- ============================================================================
-- JalSathi - Supabase (PostgreSQL) Schema & Row Level Security (RLS) Policies
-- Run this complete script in: Supabase Dashboard -> SQL Editor -> New Query
-- ============================================================================

CREATE EXTENSION IF NOT EXISTS pgcrypto;

-- ----------------------------------------------------------------------------
-- 1. villages
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.villages (
  id BIGSERIAL PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  gram_panchayat VARCHAR(120),
  block_taluka VARCHAR(120),
  district VARCHAR(120) NOT NULL,
  state VARCHAR(120) NOT NULL,
  pincode VARCHAR(15),
  population_approx INTEGER,
  latitude NUMERIC(10, 7),
  longitude NUMERIC(10, 7),
  is_demo BOOLEAN NOT NULL DEFAULT FALSE,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  CONSTRAINT uq_village_location UNIQUE (name, district, state)
);

-- ----------------------------------------------------------------------------
-- 2. profiles (linked to Supabase auth.users)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.profiles (
  id UUID PRIMARY KEY REFERENCES auth.users(id) ON DELETE CASCADE,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  phone VARCHAR(20),
  role VARCHAR(20) NOT NULL DEFAULT 'villager' CHECK (role IN ('villager', 'admin', 'tester')),
  village_id BIGINT REFERENCES public.villages(id) ON DELETE SET NULL,
  address VARCHAR(255),
  preferred_language VARCHAR(5) NOT NULL DEFAULT 'en' CHECK (preferred_language IN ('en', 'hi', 'mr')),
  is_active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- Automatically create profile row when a user signs up via Supabase Auth
CREATE OR REPLACE FUNCTION public.handle_new_user()
RETURNS TRIGGER
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public
AS $$
BEGIN
  INSERT INTO public.profiles (id, full_name, email, phone, role, preferred_language)
  VALUES (
    NEW.id,
    COALESCE(NEW.raw_user_meta_data->>'full_name', split_part(NEW.email, '@', 1)),
    NEW.email,
    NEW.raw_user_meta_data->>'phone',
    'villager',
    COALESCE(NEW.raw_user_meta_data->>'preferred_language', 'en')
  )
  ON CONFLICT (id) DO NOTHING;
  RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS on_auth_user_created ON auth.users;
CREATE TRIGGER on_auth_user_created
  AFTER INSERT ON auth.users
  FOR EACH ROW EXECUTE FUNCTION public.handle_new_user();

-- ----------------------------------------------------------------------------
-- 3. water_sources
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.water_sources (
  id BIGSERIAL PRIMARY KEY,
  source_code VARCHAR(32) NOT NULL UNIQUE,
  name VARCHAR(160) NOT NULL,
  source_type VARCHAR(40) NOT NULL CHECK (source_type IN ('Handpump', 'Public Tap', 'Borewell', 'Community Water Tank', 'Well', 'Other')),
  village_id BIGINT NOT NULL REFERENCES public.villages(id) ON DELETE CASCADE,
  district VARCHAR(120) NOT NULL,
  landmark VARCHAR(200),
  latitude NUMERIC(10, 7) NOT NULL,
  longitude NUMERIC(10, 7) NOT NULL,
  operational_status VARCHAR(30) NOT NULL DEFAULT 'Working' CHECK (operational_status IN ('Working', 'Not Working', 'Under Maintenance')),
  last_inspection_date DATE,
  description TEXT,
  is_demo BOOLEAN NOT NULL DEFAULT FALSE,
  created_by UUID REFERENCES public.profiles(id) ON DELETE SET NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ----------------------------------------------------------------------------
-- 4. complaints
-- ----------------------------------------------------------------------------
CREATE SEQUENCE IF NOT EXISTS public.complaint_code_seq START 100001;

CREATE TABLE IF NOT EXISTS public.complaints (
  id BIGSERIAL PRIMARY KEY,
  complaint_code VARCHAR(32) NOT NULL UNIQUE DEFAULT ('JS-' || EXTRACT(YEAR FROM NOW())::TEXT || '-' || LPAD(nextval('public.complaint_code_seq')::TEXT, 6, '0')),
  user_id UUID NOT NULL REFERENCES public.profiles(id) ON DELETE CASCADE,
  village_id BIGINT NOT NULL REFERENCES public.villages(id) ON DELETE RESTRICT,
  water_source_id BIGINT REFERENCES public.water_sources(id) ON DELETE SET NULL,
  title VARCHAR(180) NOT NULL,
  category VARCHAR(60) NOT NULL CHECK (category IN (
    'Broken Handpump',
    'No Water Supply',
    'Water Leakage',
    'Dirty or Contaminated Water',
    'Damaged Pipeline',
    'Water Tank Problems',
    'Other Water-Related Issues'
  )),
  description TEXT NOT NULL,
  village_name VARCHAR(120) NOT NULL,
  district VARCHAR(120) NOT NULL,
  state VARCHAR(120) NOT NULL,
  location_details VARCHAR(255) NOT NULL,
  latitude NUMERIC(10, 7),
  longitude NUMERIC(10, 7),
  contact_details VARCHAR(120) NOT NULL,
  submission_date DATE NOT NULL DEFAULT CURRENT_DATE,
  priority VARCHAR(20) NOT NULL DEFAULT 'Medium' CHECK (priority IN ('Low', 'Medium', 'High', 'Critical')),
  status VARCHAR(25) NOT NULL DEFAULT 'PENDING' CHECK (status IN ('PENDING', 'UNDER REVIEW', 'ASSIGNED', 'IN PROGRESS', 'RESOLVED', 'REJECTED')),
  rejection_reason TEXT,
  resolution_remarks TEXT,
  photo_path VARCHAR(255),
  resolution_photo_path VARCHAR(255),
  resolved_at TIMESTAMPTZ,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ----------------------------------------------------------------------------
-- 5. complaint_updates
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.complaint_updates (
  id BIGSERIAL PRIMARY KEY,
  complaint_id BIGINT NOT NULL REFERENCES public.complaints(id) ON DELETE CASCADE,
  updated_by UUID REFERENCES public.profiles(id) ON DELETE SET NULL,
  old_status VARCHAR(40),
  new_status VARCHAR(40) NOT NULL,
  remarks TEXT,
  photo_path VARCHAR(255),
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ----------------------------------------------------------------------------
-- 6. water_quality_tests
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.water_quality_tests (
  id BIGSERIAL PRIMARY KEY,
  test_code VARCHAR(32) NOT NULL UNIQUE,
  water_source_id BIGINT NOT NULL REFERENCES public.water_sources(id) ON DELETE CASCADE,
  tester_id UUID NOT NULL REFERENCES public.profiles(id) ON DELETE RESTRICT,
  tester_name VARCHAR(120) NOT NULL,
  test_date DATE NOT NULL,
  testing_location VARCHAR(200) NOT NULL,
  ph_value NUMERIC(4, 2) NOT NULL,
  turbidity_ntu NUMERIC(7, 2) NOT NULL,
  tds_ppm NUMERIC(8, 2),
  residual_chlorine_mgl NUMERIC(5, 2),
  temperature_c NUMERIC(5, 2),
  coliform_observed VARCHAR(40) NOT NULL DEFAULT 'Not Tested',
  testing_method VARCHAR(120) NOT NULL,
  remarks TEXT,
  attachment_path VARCHAR(255),
  review_status VARCHAR(40) NOT NULL DEFAULT 'Submitted for Review',
  admin_review_notes TEXT,
  reviewed_by UUID REFERENCES public.profiles(id) ON DELETE SET NULL,
  reviewed_at TIMESTAMPTZ,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ----------------------------------------------------------------------------
-- 7. notifications
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.notifications (
  id BIGSERIAL PRIMARY KEY,
  user_id UUID NOT NULL REFERENCES public.profiles(id) ON DELETE CASCADE,
  title VARCHAR(180) NOT NULL,
  message TEXT NOT NULL,
  type VARCHAR(40) NOT NULL DEFAULT 'system',
  related_complaint_id BIGINT REFERENCES public.complaints(id) ON DELETE CASCADE,
  related_test_id BIGINT REFERENCES public.water_quality_tests(id) ON DELETE CASCADE,
  is_read BOOLEAN NOT NULL DEFAULT FALSE,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ============================================================================
-- TABLE PERMISSIONS (Required for Supabase PostgREST anon & authenticated)
-- ============================================================================
GRANT USAGE ON SCHEMA public TO anon, authenticated, service_role;
GRANT SELECT ON public.villages, public.water_sources, public.water_quality_tests TO anon, authenticated, service_role;
GRANT SELECT, INSERT, UPDATE ON public.profiles, public.complaints, public.complaint_updates, public.notifications TO authenticated, service_role;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO authenticated, service_role;

-- ============================================================================
-- ROW LEVEL SECURITY (RLS) POLICIES
-- ============================================================================
ALTER TABLE public.villages ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.profiles ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.water_sources ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.complaints ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.complaint_updates ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.water_quality_tests ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.notifications ENABLE ROW LEVEL SECURITY;

-- Public read access for village directory, water sources, and water quality screenings
DROP POLICY IF EXISTS "Public read villages" ON public.villages;
CREATE POLICY "Public read villages" ON public.villages FOR SELECT USING (TRUE);

DROP POLICY IF EXISTS "Public read water_sources" ON public.water_sources;
CREATE POLICY "Public read water_sources" ON public.water_sources FOR SELECT USING (TRUE);

DROP POLICY IF EXISTS "Public read water_quality_tests" ON public.water_quality_tests;
CREATE POLICY "Public read water_quality_tests" ON public.water_quality_tests FOR SELECT USING (TRUE);

-- Profiles: users can view and update only their own profile
DROP POLICY IF EXISTS "Users view own profile" ON public.profiles;
CREATE POLICY "Users view own profile" ON public.profiles FOR SELECT USING (auth.uid() = id);

DROP POLICY IF EXISTS "Users update own profile" ON public.profiles;
CREATE POLICY "Users update own profile" ON public.profiles FOR UPDATE USING (auth.uid() = id);

-- Complaints: villagers view & create their own; admins view & update all
DROP POLICY IF EXISTS "Users view own complaints" ON public.complaints;
CREATE POLICY "Users view own complaints" ON public.complaints FOR SELECT
  USING (auth.uid() = user_id OR EXISTS (SELECT 1 FROM public.profiles p WHERE p.id = auth.uid() AND p.role = 'admin'));

DROP POLICY IF EXISTS "Users insert own complaints" ON public.complaints;
CREATE POLICY "Users insert own complaints" ON public.complaints FOR INSERT
  WITH CHECK (auth.uid() = user_id);

DROP POLICY IF EXISTS "Admins update complaints" ON public.complaints;
CREATE POLICY "Admins update complaints" ON public.complaints FOR UPDATE
  USING (EXISTS (SELECT 1 FROM public.profiles p WHERE p.id = auth.uid() AND p.role = 'admin'));

-- Complaint updates: readable by complaint owner or admin
DROP POLICY IF EXISTS "Read complaint updates" ON public.complaint_updates;
CREATE POLICY "Read complaint updates" ON public.complaint_updates FOR SELECT
  USING (EXISTS (
    SELECT 1 FROM public.complaints c
    WHERE c.id = complaint_id AND (c.user_id = auth.uid() OR EXISTS (SELECT 1 FROM public.profiles p WHERE p.id = auth.uid() AND p.role = 'admin'))
  ));

-- Notifications: users read & mark their own notifications
DROP POLICY IF EXISTS "Users read own notifications" ON public.notifications;
CREATE POLICY "Users read own notifications" ON public.notifications FOR SELECT USING (auth.uid() = user_id);

DROP POLICY IF EXISTS "Users update own notifications" ON public.notifications;
CREATE POLICY "Users update own notifications" ON public.notifications FOR UPDATE USING (auth.uid() = user_id);

-- Optional sample villages for testing
INSERT INTO public.villages (name, gram_panchayat, block_taluka, district, state, pincode, population_approx, latitude, longitude, is_demo)
VALUES
  ('Suryapur (Demo)', 'Suryapur GP', 'Haveli', 'Pune', 'Maharashtra', '412101', 2450, 18.5204300, 73.8567440, TRUE),
  ('Jalgaon Khurd (Demo)', 'Jalgaon Khurd GP', 'Baramati', 'Pune', 'Maharashtra', '413102', 1820, 18.1518000, 74.5768000, TRUE),
  ('Amritnagar (Demo)', 'Amritnagar GP', 'Sinnar', 'Nashik', 'Maharashtra', '422103', 3100, 19.8453000, 73.9985000, TRUE)
ON CONFLICT (name, district, state) DO NOTHING;
