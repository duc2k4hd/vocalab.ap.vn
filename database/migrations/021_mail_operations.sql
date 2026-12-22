ALTER TABLE email_outbox ADD COLUMN resend_count INT NOT NULL DEFAULT 0;
CREATE INDEX ix_ai_month ON ai_requests(created_at,status);
