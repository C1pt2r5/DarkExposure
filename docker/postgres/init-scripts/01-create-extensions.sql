-- =============================================================================
-- DarkExposure - PostgreSQL Extension Setup
-- Run on first container start
-- =============================================================================

-- Enable required extensions
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";        -- UUID generation
CREATE EXTENSION IF NOT EXISTS "pgcrypto";         -- Cryptographic functions
CREATE EXTENSION IF NOT EXISTS "pg_trgm";          -- Trigram similarity for fuzzy search
CREATE EXTENSION IF NOT EXISTS "unaccent";         -- Text normalization

-- Optional: For advanced text search
CREATE EXTENSION IF NOT EXISTS "tsvector";         -- Built-in text search

-- Create GIN indexes for full-text search on common columns
-- These will be created by migrations, but we can set up helpers here

-- Function to generate tsvector from JSONB for FTS
CREATE OR REPLACE FUNCTION jsonb_to_tsvector(document jsonb)
RETURNS tsvector AS $$
DECLARE
    result tsvector;
BEGIN
    SELECT to_tsvector('english', 
        COALESCE(document->>'title', '') || ' ' ||
        COALESCE(document->>'content', '') || ' ' ||
        COALESCE(document->>'description', '') || ' ' ||
        COALESCE(document->>'tags', '')
    ) INTO result;
    RETURN result;
END;
$$ LANGUAGE plpgsql IMMUTABLE;

-- Create schema for application tables if not exists
-- Schema is managed by Laravel migrations

-- Set default privileges for application user
GRANT USAGE ON SCHEMA public TO darkexposure_user;
GRANT CREATE ON SCHEMA public TO darkexposure_user;
GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA public TO darkexposure_user;
GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA public TO darkexposure_user;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON TABLES TO darkexposure_user;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON SEQUENCES TO darkexposure_user;

-- Create archive directory for WAL archiving
-- Note: This would typically be a mounted volume in production
-- CREATE DIRECTORY /var/lib/postgresql/archive;

-- Optimize statistics collection
ANALYZE;