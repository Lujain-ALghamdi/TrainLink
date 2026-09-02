-- ============================================================================
-- TrainLink — replace real-company demo data with fictional training entities
-- ----------------------------------------------------------------------------
-- WHY:  the original seed used real companies (Saudi Aramco, STC, Elm), which
--       could wrongly imply a real partnership. This swaps them for clearly
--       fictional entities with original SVG logos.
--
-- SAFE: only UPDATE/DELETE by primary key or user_id. No schema changes, no
--       columns renamed, no foreign keys altered. Run ONCE in phpMyAdmin
--       (Database  ->  SQL tab  ->  paste  ->  Go).
--
-- Upload these logo files first (InfinityFree File Manager / FTP):
--   uploads/logos/vertex-digital.svg
--   uploads/logos/corelink-technologies.svg
--   uploads/logos/orbit-systems.svg
-- ============================================================================

START TRANSACTION;

-- ---- user_id 9  (previously "Saudi Aramco") ------------------------------
UPDATE `users`
   SET `full_name` = 'Vertex Digital',
       `email`     = 'careers@vertexdigital.example'
 WHERE `id` = 9;

UPDATE `training_supervisors`
   SET `company_name` = 'Vertex Digital',
       `location`     = 'Riyadh',
       `website`      = 'https://www.vertexdigital.example',
       `logo_path`    = 'vertex-digital.svg',
       `position`     = 'Training Manager',
       `department`   = 'Software Engineering'
 WHERE `user_id` = 9;

-- ---- user_id 10 (previously "STC") -------------------------------------
UPDATE `users`
   SET `full_name` = 'CoreLink Technologies',
       `email`     = 'talent@corelinktech.example'
 WHERE `id` = 10;

UPDATE `training_supervisors`
   SET `company_name` = 'CoreLink Technologies',
       `location`     = 'Jeddah',
       `website`      = 'https://www.corelinktech.example',
       `logo_path`    = 'corelink-technologies.svg',
       `position`     = 'Programs Lead',
       `department`   = 'Enterprise Systems'
 WHERE `user_id` = 10;

-- ---- user_id 11 (previously "Elm") -----------------------------------
UPDATE `users`
   SET `full_name` = 'Orbit Systems Group',
       `email`     = 'internships@orbitsystems.example'
 WHERE `id` = 11;

UPDATE `training_supervisors`
   SET `company_name` = 'Orbit Systems Group',
       `location`     = 'Dammam',
       `website`      = 'https://www.orbitsystems.example',
       `logo_path`    = 'orbit-systems.svg',
       `position`     = 'HR Business Partner',
       `department`   = 'Digital Government Solutions'
 WHERE `user_id` = 11;

-- ---- remove the placeholder / test opportunity ("ddddddd") -------------
DELETE FROM `applications`  WHERE `opportunity_id` = 4;
DELETE FROM `opportunities` WHERE `id` = 4 AND `title` = 'ddddddd';

-- ---- tidy the remaining seed opportunities' copy ----------------------
UPDATE `opportunities` SET
   `title`             = 'Backend Web Development Intern',
   `description`       = 'Join the Vertex Digital platform team to build and maintain PHP/MySQL services powering internal products. You will work alongside senior engineers on real features, from database design to REST endpoints.',
   `requirements`      = 'Completed coursework in web development; working knowledge of PHP and SQL; familiarity with Git.',
   `goals`            = 'Ship production-ready API endpoints; understand a real deployment workflow; write maintainable, reviewed code.',
   `learning_outcomes` = 'Confident building CRUD APIs in PHP; able to model relational data; comfortable with code review and version control.'
 WHERE `id` = 1;

UPDATE `opportunities` SET
   `title`             = 'Cybersecurity Operations Trainee',
   `description`       = 'Support the CoreLink security operations team with monitoring, log review and basic incident triage under supervision. A structured introduction to defensive security in an enterprise environment.',
   `requirements`      = 'Networking fundamentals; interest in security; basic Linux command line.',
   `goals`            = 'Understand SOC workflows; assist with routine audits; document findings clearly.',
   `learning_outcomes` = 'Able to read and interpret security logs; familiar with common alert types; understands incident escalation.'
 WHERE `id` = 2;

UPDATE `opportunities` SET
   `title`             = 'Flutter Mobile Developer Intern',
   `description`       = 'Work with the Orbit Systems mobile team to build cross-platform features in Flutter for public-sector service apps, focusing on clean UI implementation and accessibility.',
   `requirements`      = 'Dart basics; one completed mobile or UI project; understanding of REST APIs.',
   `goals`            = 'Deliver polished, tested UI components; integrate with backend services; follow the team design system.',
   `learning_outcomes` = 'Comfortable building responsive Flutter screens; able to consume APIs; understands mobile release basics.'
 WHERE `id` = 3;

COMMIT;

-- Done. Verify:  SELECT user_id, company_name, location, logo_path FROM training_supervisors;
