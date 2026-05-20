INSERT INTO accounts (id, name) VALUES
    (1, 'Acme Marketing'),
    (2, 'Beta Growth'),
    (3, 'Northwind Digital');

-- Core visitors (used by integration tests — do not change)
INSERT INTO visitors (id, account_id, external_id, first_seen_at) VALUES
    (1, 1, 'v_1001', '2026-05-01 08:00:00'),
    (2, 1, 'v_1002', '2026-05-02 09:15:00'),
    (3, 1, 'v_1003', '2026-05-05 14:00:00'),
    (4, 1, 'v_1004', '2026-04-20 10:00:00'),
    (5, 2, 'v_2001', '2026-05-01 11:00:00');

-- Placeholder visitors (mixed across tenants 1–3)
INSERT INTO visitors (id, account_id, external_id, first_seen_at) VALUES
    (6, 1, 'v_1101', '2026-01-03 10:00:00'),
    (7, 1, 'v_1102', '2026-01-07 09:30:00'),
    (8, 1, 'v_1103', '2026-02-04 11:15:00'),
    (9, 1, 'v_1104', '2026-03-01 08:00:00'),
    (10, 1, 'v_1105', '2026-04-02 13:45:00'),
    (11, 2, 'v_2101', '2026-01-05 09:00:00'),
    (12, 2, 'v_2102', '2026-02-06 10:30:00'),
    (13, 2, 'v_2103', '2026-03-08 14:00:00'),
    (14, 3, 'v_3001', '2026-01-09 08:30:00'),
    (15, 3, 'v_3002', '2026-01-13 10:20:00');

-- Core page views (used by integration tests — do not change)
INSERT INTO page_views (visitor_id, path, occurred_at) VALUES
    (1, '/', '2026-05-01 08:00:00'),
    (1, '/pricing', '2026-05-03 10:00:00'),
    (1, '/pricing', '2026-05-04 10:30:00'),
    (1, '/demo', '2026-05-14 12:30:00'),
    (2, '/', '2026-05-02 09:15:00'),
    (2, '/pricing', '2026-05-03 09:20:00'),
    (2, '/blog/visitor-identification', '2026-05-10 16:45:00'),
    (3, '/', '2026-05-05 14:00:00'),
    (3, '/pricing', '2026-05-05 14:05:00'),
    (4, '/pricing', '2026-04-25 10:00:00'),
    (5, '/pricing', '2026-05-12 11:00:00'),
    (5, '/demo', '2026-05-13 11:30:00');

-- Placeholder page views: 10 per month, Jan 2026 through May 10 2026
-- Accounts 1–2: Jan–Apr only (keeps May 1–15 test windows clean for Acme/Beta)
-- Account 3: Jan–May 10 (May volume lives on the third tenant)
INSERT INTO page_views (visitor_id, path, occurred_at) VALUES
    -- January 2026
    (6, '/', '2026-01-03 10:00:00'),
    (7, '/pricing', '2026-01-07 09:30:00'),
    (8, '/demo', '2026-01-11 10:15:00'),
    (9, '/about', '2026-01-15 08:45:00'),
    (10, '/contact', '2026-01-19 13:30:00'),
    (11, '/pricing', '2026-01-05 09:00:00'),
    (12, '/demo', '2026-01-09 14:00:00'),
    (13, '/blog/visitor-identification', '2026-01-13 10:20:00'),
    (14, '/', '2026-01-17 09:50:00'),
    (15, '/pricing', '2026-01-21 08:40:00'),

    -- February 2026
    (6, '/pricing', '2026-02-04 11:00:00'),
    (7, '/demo', '2026-02-08 09:30:00'),
    (8, '/about', '2026-02-12 09:15:00'),
    (9, '/pricing', '2026-02-16 14:45:00'),
    (10, '/blog/visitor-identification', '2026-02-20 08:20:00'),
    (11, '/', '2026-02-06 10:30:00'),
    (12, '/pricing', '2026-02-10 11:30:00'),
    (13, '/demo', '2026-02-14 15:15:00'),
    (14, '/contact', '2026-02-18 09:45:00'),
    (15, '/about', '2026-02-22 16:00:00'),

    -- March 2026
    (6, '/demo', '2026-03-01 08:00:00'),
    (7, '/about', '2026-03-05 10:30:00'),
    (8, '/pricing', '2026-03-09 12:00:00'),
    (9, '/contact', '2026-03-13 09:15:00'),
    (10, '/', '2026-03-17 11:45:00'),
    (11, '/pricing', '2026-03-08 14:00:00'),
    (12, '/blog/visitor-identification', '2026-03-12 08:50:00'),
    (13, '/about', '2026-03-16 13:20:00'),
    (14, '/demo', '2026-03-20 15:00:00'),
    (15, '/', '2026-03-24 10:10:00'),

    -- April 2026
    (6, '/about', '2026-04-02 13:45:00'),
    (7, '/pricing', '2026-04-06 09:30:00'),
    (8, '/blog/visitor-identification', '2026-04-10 11:00:00'),
    (9, '/demo', '2026-04-14 14:20:00'),
    (10, '/pricing', '2026-04-18 08:40:00'),
    (11, '/contact', '2026-04-10 09:15:00'),
    (12, '/', '2026-04-14 10:50:00'),
    (13, '/pricing', '2026-04-18 16:30:00'),
    (14, '/about', '2026-04-22 09:05:00'),
    (15, '/demo', '2026-04-26 11:25:00'),

    -- May 2026 through May 10 (account 3 only)
    (14, '/contact', '2026-05-01 08:30:00'),
    (15, '/about', '2026-05-02 10:00:00'),
    (14, '/demo', '2026-05-03 09:10:00'),
    (15, '/blog/visitor-identification', '2026-05-04 11:40:00'),
    (14, '/about', '2026-05-05 13:05:00'),
    (15, '/contact', '2026-05-06 08:55:00'),
    (14, '/demo', '2026-05-07 15:20:00'),
    (15, '/pricing', '2026-05-08 10:35:00'),
    (14, '/blog/visitor-identification', '2026-05-09 12:50:00'),
    (15, '/contact', '2026-05-10 09:00:00');

-- Core identity events (used by integration tests — do not change)
INSERT INTO identity_events (visitor_id, email, company, occurred_at) VALUES
    (1, 'ana@example.com', 'Acme', '2026-05-04 11:00:00'),
    (1, 'ana.silva@example.com', 'Acme', '2026-05-13 08:30:00'),
    (2, 'bruno@example.com', 'Orbit', '2026-05-11 09:00:00'),
    (5, 'carla@example.com', 'Beta', '2026-05-13 12:00:00');

-- Placeholder identity events (spread across tenants 1–3)
INSERT INTO identity_events (visitor_id, email, company, occurred_at) VALUES
    (6, 'visitor.1101@example.com', 'Contoso', '2026-01-06 12:00:00'),
    (7, 'visitor.1102@example.com', 'Fabrikam', '2026-01-10 10:30:00'),
    (8, 'visitor.1103@example.com', 'Globex', '2026-02-05 14:15:00'),
    (9, 'visitor.1104@example.com', 'Initech', '2026-03-02 09:45:00'),
    (10, 'visitor.1105@example.com', 'Umbrella', '2026-04-03 11:20:00'),
    (11, 'visitor.2101@example.com', 'Stark', '2026-01-08 13:00:00'),
    (12, 'visitor.2102@example.com', 'Wayne', '2026-02-07 15:30:00'),
    (13, 'visitor.2103@example.com', 'Oscorp', '2026-03-09 10:00:00'),
    (14, 'visitor.3001@example.com', 'Northwind', '2026-04-05 12:40:00'),
    (15, 'visitor.3002@example.com', 'Cyberdyne', '2026-05-02 08:15:00');
