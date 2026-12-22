-- KK34703 MyIntern
-- Module 5: Document Management
-- Run this once on an existing myintern_project database.

USE `myintern_project`;

ALTER TABLE `documents`
  MODIFY `doc_type`
  enum('transcript','offer_letter','training_form','report','other')
  NOT NULL;

ALTER TABLE `documents`
  ADD COLUMN IF NOT EXISTS `status`
  enum('Draft','Submitted','Reviewed','Approved')
  NOT NULL DEFAULT 'Draft'
  AFTER `stored_name`;

-- Existing documents receive a sensible initial status.
UPDATE `documents`
SET `status` = 'Submitted'
WHERE `status` = 'Draft'
  AND `doc_type` IN ('transcript', 'offer_letter');
