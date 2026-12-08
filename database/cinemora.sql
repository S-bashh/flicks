-- FLICKS schema + sample data. Import via phpMyAdmin (database must already exist, or this creates it).
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(40) NOT NULL UNIQUE,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  status ENUM('active','suspended','pending') NOT NULL DEFAULT 'active',
  email_verified_at DATETIME NULL,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  last_login_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE oauth_identities (
  provider VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  subject VARCHAR(191) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  email VARCHAR(190) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (provider, subject),
  KEY idx_oauth_identities_user (user_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE roles (
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(40) NOT NULL UNIQUE,
  label VARCHAR(80) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE permissions (
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE,
  label VARCHAR(120) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE role_permissions (
  role_id SMALLINT UNSIGNED NOT NULL,
  permission_id SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE user_roles (
  user_id BIGINT UNSIGNED NOT NULL,
  role_id SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, role_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE password_resets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE email_verifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE login_attempts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  identifier VARCHAR(190) NOT NULL,
  ip_address VARBINARY(16) NOT NULL,
  succeeded TINYINT(1) NOT NULL DEFAULT 0,
  attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_attempt_ident (identifier, attempted_at),
  INDEX idx_attempt_ip (ip_address, attempted_at)
) ENGINE=InnoDB;

CREATE TABLE genres (
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE,
  slug VARCHAR(80) NOT NULL UNIQUE,
  tmdb_id INT UNSIGNED NULL
) ENGINE=InnoDB;

CREATE TABLE movies (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tmdb_id INT UNSIGNED NULL UNIQUE,
  slug VARCHAR(190) NOT NULL UNIQUE,
  title VARCHAR(255) NOT NULL,
  original_title VARCHAR(255) NULL,
  alt_titles VARCHAR(500) NULL,
  synopsis TEXT NULL,
  release_date DATE NULL,
  release_year SMALLINT UNSIGNED NULL,
  runtime_minutes SMALLINT UNSIGNED NULL,
  country VARCHAR(80) NULL,
  language VARCHAR(40) NULL,
  rating DECIMAL(3,1) NOT NULL DEFAULT 0.0,
  popularity DECIMAL(10,3) NOT NULL DEFAULT 0,
  director VARCHAR(160) NULL,
  production_info VARCHAR(500) NULL,
  trailer_youtube_id VARCHAR(20) NULL,
  poster_path VARCHAR(255) NULL,
  backdrop_path VARCHAR(255) NULL,
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  created_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_movie_status_release (status, release_date),
  INDEX idx_movie_status_pop (status, popularity),
  INDEX idx_movie_status_rating (status, rating),
  INDEX idx_movie_year (release_year),
  INDEX idx_movie_title (title(100)),
  FULLTEXT KEY ft_movie_titles (title, original_title, alt_titles),
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE tv_shows (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tmdb_id INT UNSIGNED NULL UNIQUE,
  slug VARCHAR(190) NOT NULL UNIQUE,
  title VARCHAR(255) NOT NULL,
  original_title VARCHAR(255) NULL,
  alt_titles VARCHAR(500) NULL,
  synopsis TEXT NULL,
  first_air_date DATE NULL,
  first_air_year SMALLINT UNSIGNED NULL,
  country VARCHAR(80) NULL,
  language VARCHAR(40) NULL,
  rating DECIMAL(3,1) NOT NULL DEFAULT 0.0,
  popularity DECIMAL(10,3) NOT NULL DEFAULT 0,
  series_info VARCHAR(500) NULL,
  trailer_youtube_id VARCHAR(20) NULL,
  poster_path VARCHAR(255) NULL,
  backdrop_path VARCHAR(255) NULL,
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  created_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_show_status_pop (status, popularity),
  INDEX idx_show_status_rating (status, rating),
  INDEX idx_show_year (first_air_year),
  INDEX idx_show_title (title(100)),
  FULLTEXT KEY ft_show_titles (title, original_title, alt_titles),
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE seasons (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tv_show_id BIGINT UNSIGNED NOT NULL,
  season_number SMALLINT UNSIGNED NOT NULL,
  title VARCHAR(160) NULL,
  overview TEXT NULL,
  air_date DATE NULL,
  poster_path VARCHAR(255) NULL,
  UNIQUE KEY uq_season (tv_show_id, season_number),
  FOREIGN KEY (tv_show_id) REFERENCES tv_shows(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE episodes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  season_id BIGINT UNSIGNED NOT NULL,
  episode_number SMALLINT UNSIGNED NOT NULL,
  title VARCHAR(255) NOT NULL,
  overview TEXT NULL,
  air_date DATE NULL,
  runtime_minutes SMALLINT UNSIGNED NULL,
  still_path VARCHAR(255) NULL,
  UNIQUE KEY uq_episode (season_id, episode_number),
  FOREIGN KEY (season_id) REFERENCES seasons(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE movie_genres (
  movie_id BIGINT UNSIGNED NOT NULL,
  genre_id SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (movie_id, genre_id),
  INDEX idx_mg_genre (genre_id),
  FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE,
  FOREIGN KEY (genre_id) REFERENCES genres(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tv_show_genres (
  tv_show_id BIGINT UNSIGNED NOT NULL,
  genre_id SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (tv_show_id, genre_id),
  INDEX idx_tg_genre (genre_id),
  FOREIGN KEY (tv_show_id) REFERENCES tv_shows(id) ON DELETE CASCADE,
  FOREIGN KEY (genre_id) REFERENCES genres(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE people (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tmdb_id INT UNSIGNED NULL UNIQUE,
  name VARCHAR(160) NOT NULL,
  slug VARCHAR(190) NOT NULL UNIQUE,
  photo_path VARCHAR(255) NULL,
  INDEX idx_people_name (name)
) ENGINE=InnoDB;

CREATE TABLE movie_cast (
  movie_id BIGINT UNSIGNED NOT NULL,
  person_id BIGINT UNSIGNED NOT NULL,
  character_name VARCHAR(160) NULL,
  billing_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (movie_id, person_id),
  FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE,
  FOREIGN KEY (person_id) REFERENCES people(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tv_show_cast (
  tv_show_id BIGINT UNSIGNED NOT NULL,
  person_id BIGINT UNSIGNED NOT NULL,
  character_name VARCHAR(160) NULL,
  billing_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (tv_show_id, person_id),
  FOREIGN KEY (tv_show_id) REFERENCES tv_shows(id) ON DELETE CASCADE,
  FOREIGN KEY (person_id) REFERENCES people(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE movie_download_links (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  movie_id BIGINT UNSIGNED NOT NULL,
  url VARCHAR(2048) NOT NULL,
  resolution VARCHAR(20) NOT NULL,
  file_size VARCHAR(30) NULL,
  file_format VARCHAR(20) NULL,
  source_name VARCHAR(80) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  rights_attested TINYINT(1) NOT NULL DEFAULT 0,
  click_count INT UNSIGNED NOT NULL DEFAULT 0,
  added_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_mdl_movie (movie_id, is_active),
  FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE,
  FOREIGN KEY (added_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE episode_download_links (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  episode_id BIGINT UNSIGNED NOT NULL,
  url VARCHAR(2048) NOT NULL,
  resolution VARCHAR(20) NOT NULL,
  file_size VARCHAR(30) NULL,
  file_format VARCHAR(20) NULL,
  source_name VARCHAR(80) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  rights_attested TINYINT(1) NOT NULL DEFAULT 0,
  click_count INT UNSIGNED NOT NULL DEFAULT 0,
  added_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_edl_episode (episode_id, is_active),
  FOREIGN KEY (episode_id) REFERENCES episodes(id) ON DELETE CASCADE,
  FOREIGN KEY (added_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE download_clicks (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  link_type ENUM('movie','episode') NOT NULL,
  link_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NULL,
  ip_hash CHAR(64) NULL,
  clicked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_click_link (link_type, link_id),
  INDEX idx_click_time (clicked_at)
) ENGINE=InnoDB;

CREATE TABLE watchlists (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(80) NOT NULL DEFAULT 'Watchlist',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_watchlist (user_id, name),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE watchlist_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  watchlist_id BIGINT UNSIGNED NOT NULL,
  content_type ENUM('movie','tv_show') NOT NULL,
  content_id BIGINT UNSIGNED NOT NULL,
  added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_wl_item (watchlist_id, content_type, content_id),
  FOREIGN KEY (watchlist_id) REFERENCES watchlists(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE ratings (
  user_id BIGINT UNSIGNED NOT NULL,
  content_type ENUM('movie','tv_show') NOT NULL,
  content_id BIGINT UNSIGNED NOT NULL,
  score TINYINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, content_type, content_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reviews (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  content_type ENUM('movie','tv_show') NOT NULL,
  content_id BIGINT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  status ENUM('visible','hidden') NOT NULL DEFAULT 'visible',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_review_content (content_type, content_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE recently_viewed (
  user_id BIGINT UNSIGNED NOT NULL,
  content_type ENUM('movie','tv_show') NOT NULL,
  content_id BIGINT UNSIGNED NOT NULL,
  viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, content_type, content_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE search_history (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  query VARCHAR(190) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_sh_user (user_id, created_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE featured_content (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  content_type ENUM('movie','tv_show') NOT NULL,
  content_id BIGINT UNSIGNED NOT NULL,
  placement VARCHAR(40) NOT NULL DEFAULT 'hero',
  sort_order SMALLINT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  INDEX idx_feat (placement, is_active, sort_order)
) ENGINE=InnoDB;

CREATE TABLE homepage_sections (
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  section_key VARCHAR(40) NOT NULL UNIQUE,
  title VARCHAR(80) NOT NULL,
  sort_order SMALLINT NOT NULL DEFAULT 0,
  is_enabled TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE website_settings (
  setting_key VARCHAR(60) PRIMARY KEY,
  setting_value TEXT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE activity_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  action VARCHAR(80) NOT NULL,
  entity_type VARCHAR(40) NULL,
  entity_id BIGINT UNSIGNED NULL,
  details JSON NULL,
  ip_address VARBINARY(16) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_log_time (created_at),
  INDEX idx_log_user (user_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE metadata_cache (
  cache_key VARCHAR(120) PRIMARY KEY,
  payload MEDIUMTEXT NOT NULL,
  expires_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE removal_requests (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reference CHAR(11) NOT NULL UNIQUE,
  requester_name VARCHAR(120) NOT NULL,
  requester_email VARCHAR(190) NOT NULL,
  organization VARCHAR(160) NULL,
  target_url VARCHAR(2048) NOT NULL,
  details TEXT NOT NULL,
  signature VARCHAR(160) NOT NULL,
  status ENUM('open','reviewing','resolved','rejected') NOT NULL DEFAULT 'open',
  admin_notes TEXT NULL,
  handled_by BIGINT UNSIGNED NULL,
  ip_hash CHAR(64) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_rr_status (status, created_at),
  INDEX idx_rr_ip (ip_hash, created_at),
  FOREIGN KEY (handled_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE contact_messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  subject VARCHAR(160) NOT NULL,
  message TEXT NOT NULL,
  status ENUM('new','read','archived') NOT NULL DEFAULT 'new',
  ip_hash CHAR(64) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_cm_status (status, created_at),
  INDEX idx_cm_ip (ip_hash, created_at)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- ===== Seed: RBAC =====
INSERT INTO roles (id, name, label) VALUES (1,'super_admin','Super Administrator'),(2,'admin','Administrator'),(3,'content_manager','Content Manager');
INSERT INTO permissions (id, name, label) VALUES
(1,'content.manage','Manage movies, shows, seasons, episodes'),
(2,'links.manage','Manage download links'),
(3,'users.manage','View, suspend, activate, delete users'),
(4,'roles.assign','Assign administrative roles'),
(5,'settings.manage','Manage settings, homepage, featured content'),
(6,'logs.view','View activity logs'),
(7,'metadata.import','Import metadata from TMDB'),
(8,'inbox.manage','Handle contact messages and content removal requests');
INSERT INTO role_permissions (role_id, permission_id) VALUES
(1,1),(1,2),(1,3),(1,4),(1,5),(1,6),(1,7),
(2,1),(2,2),(2,3),(2,5),(2,6),(2,7),
(3,1),(3,2),(3,7),
(1,8),(2,8),(3,8);

-- ===== Seed: genres =====
INSERT INTO genres (name, slug) VALUES
('Action','action'),('Adventure','adventure'),('Animation','animation'),('Comedy','comedy'),('Crime','crime'),
('Documentary','documentary'),('Drama','drama'),('Fantasy','fantasy'),('Horror','horror'),('Mystery','mystery'),
('Romance','romance'),('Science Fiction','science-fiction'),('Thriller','thriller');

-- ===== Seed: fictional sample content (no real titles, no download links) =====
INSERT INTO movies (id, slug, title, synopsis, release_date, release_year, runtime_minutes, country, language, rating, popularity, director, status) VALUES
(1,'the-last-lighthouse','The Last Lighthouse','A keeper on a remote island discovers the light he tends is guiding something far older than ships.','2026-03-14',2026,118,'Norway','English',8.1,95.2,'Ingrid Solberg','published'),
(2,'neon-meridian','Neon Meridian','In a rain-soaked megacity, a courier uncovers a ledger that could topple three corporations.','2026-01-30',2026,126,'Japan','Japanese',7.6,88.4,'Kenji Arai','published'),
(3,'paper-tigers-of-lisbon','Paper Tigers of Lisbon','Two rival cartographers race to chart a city that rearranges itself every night.','2025-11-08',2025,109,'Portugal','Portuguese',7.2,71.0,'Marta Vilela','published'),
(4,'the-quiet-orbit','The Quiet Orbit','A salvage crew finds a silent station still broadcasting a lullaby.','2025-09-19',2025,134,'Canada','English',8.4,92.7,'Daniel Okafor','published'),
(5,'saffron-and-smoke','Saffron and Smoke','A chef returns home to save her grandmother restaurant and a family secret.','2025-06-05',2025,102,'India','Hindi',7.0,64.3,'Anika Rao','published'),
(6,'midnight-at-halcyon-pier','Midnight at Halcyon Pier','A seaside fair reopens after thirty years and the visitors begin to remember things that never happened.','2024-10-25',2024,97,'United Kingdom','English',6.9,59.8,'Tom Ashworth','published'),
(7,'borrowed-summers','Borrowed Summers','Three friends relive one long summer through letters found in a secondhand piano.','2024-07-12',2024,111,'France','French',7.8,66.1,'Camille Duret','published'),
(8,'ironwood-rebellion','Ironwood Rebellion','A farmer militia defends a forest kingdom from a siege machine nobody can name.','2024-04-02',2024,142,'New Zealand','English',7.4,80.5,'Hana Whitcombe','published');
INSERT INTO movie_genres (movie_id, genre_id) SELECT 1,id FROM genres WHERE slug IN ('mystery','drama');
INSERT INTO movie_genres (movie_id, genre_id) SELECT 2,id FROM genres WHERE slug IN ('science-fiction','thriller','crime');
INSERT INTO movie_genres (movie_id, genre_id) SELECT 3,id FROM genres WHERE slug IN ('fantasy','adventure');
INSERT INTO movie_genres (movie_id, genre_id) SELECT 4,id FROM genres WHERE slug IN ('science-fiction','thriller');
INSERT INTO movie_genres (movie_id, genre_id) SELECT 5,id FROM genres WHERE slug IN ('drama','romance');
INSERT INTO movie_genres (movie_id, genre_id) SELECT 6,id FROM genres WHERE slug IN ('horror','mystery');
INSERT INTO movie_genres (movie_id, genre_id) SELECT 7,id FROM genres WHERE slug IN ('romance','drama');
INSERT INTO movie_genres (movie_id, genre_id) SELECT 8,id FROM genres WHERE slug IN ('fantasy','action','adventure');

INSERT INTO tv_shows (id, slug, title, synopsis, first_air_date, first_air_year, country, language, rating, popularity, status) VALUES
(1,'harbor-city-nights','Harbor City Nights','A night-shift detective unit polices a port city that never sleeps.','2025-02-10',2025,'United States','English',8.0,90.1,'published'),
(2,'the-glass-archive','The Glass Archive','Archivists discover that every document they restore rewrites a small piece of the present.','2024-09-04',2024,'United Kingdom','English',8.3,86.9,'published'),
(3,'little-comets','Little Comets','An animated family comedy about a household of reluctant space tourists.','2026-01-12',2026,'Canada','English',7.5,61.4,'published'),
(4,'salt-road','Salt Road','A caravan crosses a continent in a world where water is currency.','2023-05-21',2023,'Morocco','Arabic',7.9,70.2,'published');
INSERT INTO tv_show_genres (tv_show_id, genre_id) SELECT 1,id FROM genres WHERE slug IN ('crime','drama');
INSERT INTO tv_show_genres (tv_show_id, genre_id) SELECT 2,id FROM genres WHERE slug IN ('mystery','science-fiction');
INSERT INTO tv_show_genres (tv_show_id, genre_id) SELECT 3,id FROM genres WHERE slug IN ('animation','comedy');
INSERT INTO tv_show_genres (tv_show_id, genre_id) SELECT 4,id FROM genres WHERE slug IN ('adventure','drama');
INSERT INTO seasons (id, tv_show_id, season_number, title) VALUES (1,1,1,'Season 1'),(2,1,2,'Season 2'),(3,2,1,'Season 1');
INSERT INTO episodes (season_id, episode_number, title, overview, runtime_minutes) VALUES
(1,1,'Dead Reckoning','The unit takes its first case at the docks.',48),
(1,2,'Low Tide','A witness vanishes between shifts.',46),
(1,3,'Manifest','A shipping record does not add up.',47),
(2,1,'Return Cargo','The unit returns to a case thought closed.',49),
(3,1,'Restoration','A faded ledger changes overnight.',52),
(3,2,'Provenance','Every owner of the ledger has a story.',51);

INSERT INTO people (id, name, slug) VALUES (1,'Mara Lindqvist','mara-lindqvist'),(2,'Jonas Reyes','jonas-reyes'),(3,'Aiko Tanabe','aiko-tanabe');
INSERT INTO movie_cast (movie_id, person_id, character_name, billing_order) VALUES (1,1,'Elsa',1),(1,2,'Tobias',2),(2,3,'Rin',1),(2,2,'Voss',2);
INSERT INTO tv_show_cast (tv_show_id, person_id, character_name, billing_order) VALUES (1,2,'Det. Cruz',1),(1,1,'Chief Ahlberg',2);

INSERT INTO featured_content (content_type, content_id, placement, sort_order) VALUES ('movie',1,'hero',1);
INSERT INTO homepage_sections (section_key, title, sort_order) VALUES ('trending','Trending now',1),('latest','Latest releases',2),('shows','Popular TV shows',3),('genres','Browse by genre',4),('added','Recently added',5),('top','Top rated',6);
INSERT INTO website_settings (setting_key, setting_value) VALUES ('site_tagline','Discover movies and series worth your time.'),('allow_registration','1'),('search_history_enabled','1');
