<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
use Phung\Content;
use Phung\Funnel;
require_once __DIR__.'/../src/db.php';

final class KitTest extends TestCase {
    public function testDraftHistoryAndEscaping(): void {
        $site=new Content(database(':memory:'));
        $old=$site->published();
        $draft=$site->validate(['brand'=>'ABC','domain'=>'https://example.org/','headline'=>'</script>']+$old);
        $site->save($draft,false);
        self::assertSame($old,$site->published());
        self::assertSame('ABC',$site->draft()['brand']);
        $site->save($draft,true);
        self::assertSame('https://example.org',$site->published()['domain']);
        self::assertSame($old['brand'],$site->version(1)['brand']);
    }
    public function testAllPresets(): void {
        $site=new Content(database(':memory:'));
        $presets=json_decode(file_get_contents(__DIR__.'/../config/presets.json'),true,512,JSON_THROW_ON_ERROR);
        self::assertCount(10,$presets);
        foreach ($presets as $preset) {
            $checked=$site->validate($preset+$site->published());
            self::assertSame($preset['headline'],$checked['headline']);
        }
    }
    public function testInvalidCanonicalRejected(): void {
        $site=new Content(database(':memory:'));
        $this->expectException(InvalidArgumentException::class);
        $site->validate(['domain'=>'javascript:alert(1)']+$site->published());
    }
    public function testTwoFactorRejectsReuse(): void {
        $_SESSION=[];
        $dir=sys_get_temp_dir().'/factor-'.bin2hex(random_bytes(8));
        mkdir($dir,0700);
        $factor=new Phung\SecondFactor($dir);
        $secret=$factor->enrollment();
        $generator=new PragmaRX\Google2FA\Google2FA();
        $step=$generator->getTimestamp();
        $code=$generator->oathTotp($secret,$step-1);
        self::assertTrue($factor->enable($code));
        self::assertTrue($factor->enabled());
        self::assertFalse($factor->consume($code));
        $new=$generator->oathTotp($secret,$step);
        self::assertTrue($factor->consume($new));
        self::assertFalse($factor->consume($new));
        $factor->reset();
        self::assertFalse($factor->enabled());
        unset($factor);
        unlink($dir.'/security.sqlite');
        rmdir($dir);
    }
    public function testEventsDeduplicated(): void {
        $_SESSION=[];
        $db=database(':memory:');
        $tracker=new Funnel($db);
        $id=$tracker->open('demo','test');
        $tracker->event($id,'start');
        $tracker->event($id,'start');
        $tracker->event($id,'click');
        $tracker->event($id,'sent');
        self::assertSame(1,$db->query('SELECT starts FROM funnel')->fetchColumn());
        self::assertSame(1,$db->query('SELECT sent FROM funnel')->fetchColumn());
        self::assertSame(1,$db->query('SELECT clicks FROM funnel')->fetchColumn());
    }
}
