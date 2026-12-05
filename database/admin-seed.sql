-- Promote your own registered account to administrator.
-- First create your account from the homepage Register button or /register.
-- Replace YOUR_REGISTERED_EMAIL with that account's email and run in phpMyAdmin.
INSERT INTO roles (name, slug, description, created_at, updated_at)
SELECT 'Super Admin', 'super-admin', 'Full platform access', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE slug='super-admin');
INSERT INTO user_roles (user_id, role_id)
SELECT u.id, r.id FROM users u JOIN roles r ON r.slug='super-admin'
WHERE u.email='YOUR_REGISTERED_EMAIL'
AND NOT EXISTS (SELECT 1 FROM user_roles ur WHERE ur.user_id=u.id AND ur.role_id=r.id);
-- Log out and sign in again. Email and password are the ones you registered with.
