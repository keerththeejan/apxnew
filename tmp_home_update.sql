INSERT INTO destinations (name, slug, country, description, image_path, is_featured, is_active, sort_order)
SELECT 'Maldives', 'maldives', 'Maldives', 'Paradise beaches', '/images/dest-maldives.jpg', 1, 1, 0
WHERE NOT EXISTS (SELECT 1 FROM destinations WHERE slug = 'maldives');

UPDATE destinations SET image_path = '/images/dest-singapore.jpg' WHERE slug = 'singapore' AND (image_path IS NULL OR image_path = '');
UPDATE destinations SET image_path = '/images/dest-dubai.jpg' WHERE slug = 'dubai' AND (image_path IS NULL OR image_path = '');
UPDATE destinations SET image_path = '/images/dest-thailand.jpg' WHERE slug = 'bangkok' AND (image_path IS NULL OR image_path = '');
UPDATE destinations SET image_path = '/images/dest-maldives.jpg' WHERE slug = 'maldives' AND (image_path IS NULL OR image_path = '');

UPDATE blog_posts SET cover_image_path = '/images/news-tips.jpg' WHERE slug = 'top-5-travel-tips-2026' AND (cover_image_path IS NULL OR cover_image_path = '');

INSERT INTO blog_posts (title, slug, excerpt, content, cover_image_path, status, published_at)
SELECT 'New Visa Requirements in 2026', 'new-visa-requirements-2026', 'Important updates for international travel.', 'Important updates for international travel. Contact APX for the latest visa guidance for your route.', '/images/news-visa.jpg', 'published', NOW()
WHERE NOT EXISTS (SELECT 1 FROM blog_posts WHERE slug = 'new-visa-requirements-2026');

INSERT INTO blog_posts (title, slug, excerpt, content, cover_image_path, status, published_at)
SELECT 'Best Island Destinations', 'best-island-destinations', 'Explore the most beautiful islands around the world.', 'Explore the most beautiful islands around the world, from the Maldives to Thailand.', '/images/news-islands.jpg', 'published', NOW()
WHERE NOT EXISTS (SELECT 1 FROM blog_posts WHERE slug = 'best-island-destinations');
