<?php
declare(strict_types=1);
function database(string $path): PDO {
    $db = new PDO('sqlite:'.$path, null, null, [
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT=>5
    ]);
    $db->exec("CREATE TABLE IF NOT EXISTS leads (
        id INTEGER PRIMARY KEY, name TEXT NOT NULL, phone TEXT NOT NULL, email TEXT NOT NULL,
        message TEXT NOT NULL, status TEXT NOT NULL DEFAULT 'new', note TEXT NOT NULL DEFAULT '',
        utm_source TEXT, utm_medium TEXT, utm_campaign TEXT, utm_content TEXT,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, consent_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    );
    CREATE INDEX IF NOT EXISTS by_phone ON leads(phone,created_at);
    CREATE TABLE IF NOT EXISTS limits (key TEXT PRIMARY KEY, hits INTEGER NOT NULL, expires INTEGER NOT NULL)");
    if ((int)$db->query('PRAGMA user_version')->fetchColumn()<2) {
        $db->exec('BEGIN IMMEDIATE');
        try {
            $fields=array_column($db->query('PRAGMA table_info(leads)')->fetchAll(),'name');
            foreach (['due'=>'TEXT','deleted_at'=>'TEXT','amount'=>'INTEGER NOT NULL DEFAULT 0','manual'=>'INTEGER NOT NULL DEFAULT 0','updated_at'=>'TEXT'] as $k=>$type)
                if (!in_array($k,$fields,true)) $db->exec("ALTER TABLE leads ADD COLUMN $k $type");
            $db->exec("CREATE TABLE IF NOT EXISTS pageviews (
                day TEXT, source TEXT, campaign TEXT, hits INTEGER DEFAULT 1, PRIMARY KEY(day,source,campaign));
                CREATE INDEX IF NOT EXISTS lead_period ON leads(deleted_at,created_at);
                CREATE INDEX IF NOT EXISTS lead_due ON leads(due);
                PRAGMA user_version=2; COMMIT");
        } catch (Throwable $e) { $db->exec('ROLLBACK'); throw $e; }
    }
    $db->exec("CREATE TABLE IF NOT EXISTS smtp_settings (
        id INTEGER PRIMARY KEY CHECK (id=1), host TEXT, port INTEGER, mode TEXT, username TEXT,
        sender TEXT, sender_name TEXT, recipient TEXT, sealed TEXT, enabled INTEGER NOT NULL DEFAULT 0
    );
    CREATE TABLE IF NOT EXISTS smtp_events (
        id INTEGER PRIMARY KEY, lead_id INTEGER, success INTEGER NOT NULL, created_at TEXT DEFAULT CURRENT_TIMESTAMP
    )");
    if ((int)$db->query('PRAGMA user_version')->fetchColumn()<3) {
        $db->exec("BEGIN IMMEDIATE;
        CREATE TABLE IF NOT EXISTS editions(id INTEGER PRIMARY KEY AUTOINCREMENT, body TEXT NOT NULL,published INTEGER NOT NULL,created_at TEXT DEFAULT CURRENT_TIMESTAMP);
        CREATE TABLE IF NOT EXISTS funnel(day TEXT,source TEXT,campaign TEXT,sessions INTEGER DEFAULT 0,clicks INTEGER DEFAULT 0,starts INTEGER DEFAULT 0,sent INTEGER DEFAULT 0,PRIMARY KEY(day,source,campaign));
        CREATE TABLE IF NOT EXISTS costs(day TEXT,source TEXT,campaign TEXT,amount INTEGER NOT NULL,PRIMARY KEY(day,source,campaign));
        CREATE TABLE IF NOT EXISTS retries(lead_id INTEGER PRIMARY KEY,attempt INTEGER DEFAULT 0,next_at TEXT DEFAULT CURRENT_TIMESTAMP);
        PRAGMA user_version=3; COMMIT;");
    }
    return $db;
}
function query(PDO $db, string $sql, array $params=[]): PDOStatement {
    $s=$db->prepare($sql);
    $s->execute($params);
    return $s;
}
function allowed(PDO $db, string $action, int $max): bool {
    $now=time();
    $key=$action.hash('sha256',$_SERVER['REMOTE_ADDR'] ?? 'local');
    query($db,'DELETE FROM limits WHERE expires<=?',[$now]);
    query($db,'INSERT INTO limits VALUES (?,1,?) ON CONFLICT(key) DO UPDATE SET hits=hits+1',[$key,$now+300]);
    return query($db,'SELECT hits FROM limits WHERE key=?',[$key])->fetchColumn() <= $max;
}
function field(array $data, string $name): string {
    return is_string($data[$name] ?? null) ? trim(mb_scrub($data[$name],'UTF-8')) : '';
}
