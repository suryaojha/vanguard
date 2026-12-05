-- Promote an account you have just registered to Super Admin.
-- 1) Register normally at /register using your own email and a strong password.
-- 2) In phpMyAdmin, select database vanguard and open the SQL tab.
-- 3) Replace YOUR_REGISTERED_EMAIL below with that exact email, then run this.
-- This does not create or expose a default password.
INSERT INTO roles (name, slug, description, created_at, updated_at)
SELECT 'Super Admin', 'super-admin', 'Full platform access', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE slug='super-admin');

INSERT INTO user_roles (user_id, role_id)
SELECT u.id, r.id
FROM users u
JOIN roles r ON r.slug='super-admin'
WHERE u.email='YOUR_REGISTERED_EMAIL'
AND NOT EXISTS (
  SELECT 1 FROM user_roles ur WHERE ur.user_id=u.id AND ur.role_id=r.id
);
-- After running successfully, sign out and sign in again.
