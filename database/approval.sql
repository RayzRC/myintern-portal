-- Run this once on an existing myintern_project database
USE `myintern_project`;

ALTER TABLE `placements`
  MODIFY `status`
  enum('Draft','Submitted','Recommended','Not Recommended','Approved','Rejected')
  NOT NULL DEFAULT 'Draft';
