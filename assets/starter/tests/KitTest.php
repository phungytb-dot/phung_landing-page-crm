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
        $presets=$site->editor()['presets'];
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
    public function testLegacyDraftAndPublishedOrder(): void {
        $db=database(':memory:');
        $site=new Content($db);
        $v2=$site->published();
        unset($v2['sections']);
        $v2['price']='Giá cũ';
        $v2['visible']='faq,offer';
        $site->save($v2,true);
        $converted=$site->published()['sections'];
        self::assertSame(['faq','offer','benefits'],array_column($converted,'type'));
        self::assertSame('Giá cũ',$converted[1]['heading']);
        self::assertFalse($converted[2]['active']);
        $site->save($site->validate($site->published()),false);
        self::assertSame($converted[2]['items'],$site->draft()['sections'][2]['items']);
        self::assertSame($converted,$site->published()['sections']);
    }
    public function testSectionsPublishingContract(): void {
        $section=['type'=>'gallery','active'=>true,'items'=>[['name'=>'Ảnh']]];
        self::assertCount(20,Phung\Sections::catalog());
        self::assertCount(1,Phung\Sections::validate([$section],false));
        self::assertFalse(Phung\Sections::validate([['active'=>false]+$section],true)[0]['active']);
        $this->expectException(InvalidArgumentException::class);
        Phung\Sections::validate([$section],true);
    }
    public function testSectionInputLimits(): void {
        $invalid=[
            'bad JSON',
            [['type'=>'arbitrary','active'=>true]],
            [['type'=>'gallery','active'=>true,'items'=>[['image'=>'data:text/plain,test']]]],
            [['type'=>'demo','active'=>true,'items'=>[['url'=>'javascript:alert(1)']]]],
            array_fill(0,41,['type'=>'final','active'=>false]),
            [['type'=>'faq','active'=>true,'items'=>array_fill(0,13,[])]],
        ];
        foreach($invalid as $value) {
            try {
                Phung\Sections::validate($value,false);
                self::fail('Expected a validation error');
            } catch(InvalidArgumentException $e) {
                self::assertNotEmpty($e->getMessage());
            }
        }
    }
    public function testIntakeExamplesAndPrivateAnswers(): void {
        $db=database(':memory:');
        $site=new Content($db);
        $brief=new Phung\Brief($db,$site);
        self::assertCount(10,$brief->examples());
        foreach($brief->examples() as $name=>$example) {
            $data=$example+['owner'=>'PRIVATE-KEYWORD','traffic'=>'PRIVATE-KEYWORD'];
            $draft=$brief->draft($data);
            self::assertStringNotContainsString('PRIVATE-KEYWORD',json_encode($draft));
            self::assertSame($name==='Ebook'?'email':'phone',$draft['contact_mode']);
            self::assertSame(['audience','benefits','faq'],array_column($draft['sections'],'type'));
        }
        $brief->persist(['brand'=>'Test'],['backup'],0,1);
        self::assertSame(['backup'],$brief->state()['checked']);
        self::assertSame('Test',$brief->state()['answers']['brand']);
        $this->expectException(InvalidArgumentException::class);
        $brief->persist([],[],0,0);
    }
    public function testIncompleteBriefRejected(): void {
        $db=database(':memory:');
        $brief=new Phung\Brief($db,new Content($db));
        $this->expectException(InvalidArgumentException::class);
        $brief->draft(['industry'=>'Khác']);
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
