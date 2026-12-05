-- Vanguard administrator provisioning
-- Do NOT use a fixed/default administrator password in a public deployment.
-- Import database/complete-schema.sql first.
-- Create the first administrator using a password_hash() generated on your own
-- computer or through a one-time, access-restricted setup process, then assign
-- the existing super-admin role via user_roles.
--
-- Example role creation (safe to run once on a fresh database):
INSERT INTO roles (name, slug, description, created_at, updated_at)
SELECT 'Super Admin', 'super-admin', 'Full platform access', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE slug='super-admin');

INSERT INTO roles (name, slug, description, created_at, updated_at)
SELECT 'Admin', 'admin', 'General admin access', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE slug='admin');

-- Create an administrator user manually with a unique password hash, then:
-- INSERT INTO user_roles (user_id, role_id)
-- SELECT <YOUR_USER_ID>, id FROM roles WHERE slug='super-admin';
