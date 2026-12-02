# Define table and fields since it has no TCA
# Notifications to backend users, one row per recipient
CREATE TABLE tx_notifications_notification (
	uuid varchar(36) NOT NULL,
	userid int(11) unsigned DEFAULT '0' NOT NULL,
	severity smallint DEFAULT '0' NOT NULL,
	title text,
	message text,
	arguments text,
	action_route varchar(255) DEFAULT '' NOT NULL,
	action_arguments text,
	action_label varchar(255) DEFAULT '' NOT NULL,
	origin varchar(100) DEFAULT '' NOT NULL,
	dedup_key varchar(100) DEFAULT '' NOT NULL,
	dedup_open varchar(100) DEFAULT NULL,
	occurrences int(11) unsigned DEFAULT '1' NOT NULL,
	created int(11) unsigned DEFAULT '0' NOT NULL,
	occurred int(11) unsigned DEFAULT '0' NOT NULL,
	delivered int(11) unsigned DEFAULT '0' NOT NULL,
	read_time int(11) unsigned DEFAULT '0' NOT NULL,
	expires int(11) unsigned DEFAULT '0' NOT NULL,

	PRIMARY KEY (uuid),
	KEY user_read (userid,read_time),
	KEY expires (expires),
	UNIQUE KEY user_open_key (userid,dedup_open)
);
