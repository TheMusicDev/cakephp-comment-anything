<?php
declare(strict_types=1);

namespace TheMusicDev\CommentAnything\Test\TestCase;

use Cake\Core\Configure;
use Cake\I18n\DateTime;
use Cake\TestSuite\EmailTrait;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use CommentAnythingTestApp\Subject\ThingsSubject;
use TheMusicDev\CommentAnything\Model\Entity\Comment;
use TheMusicDev\CommentAnything\Queue\Task\CommentMailTask;

/**
 * The intake flow: send, confirm by email, delete, moderation answers. Standalone this runs on the tiny
 * tests/test_app; in the host it runs on the host's routes, so it must not lean on anything host-specific.
 */
class CommentFlowTest extends TestCase
{
    use EmailTrait;
    use IntegrationTestTrait;

    private const BASE = '/comments/confirm';
    private const SEND = '/comments/new/thing/first';

    protected function setUp(): void
    {
        parent::setUp();
        Configure::write('CommentAnything.subjects', ['thing' => ThingsSubject::class]);
        Configure::write('CommentAnything.queue', false);
        Configure::write('CommentAnything.fromEmail', 'site@example.test');
        Configure::write('CommentAnything.siteName', 'Test site');
        Configure::write('CommentAnything.ownerEmail', 'owner@example.test');
        Configure::write('CommentAnything.moderationUrl', '/admin/comments');
        $this->deleteAll();
    }

    protected function tearDown(): void
    {
        $this->deleteAll();
        parent::tearDown();
    }

    public function testSentConfirmedApprovedAndWaitingNotice(): void
    {
        $this->post(self::SEND, $this->form(['body' => '<b>Great</b> thing']));
        $this->assertRedirect('/comments/check-email/thing/first');
        $this->assertMailCount(1);
        $this->assertMailSentTo('ann@example.test');
        $token = $this->token();
        $this->assertMailContains(self::BASE . "/$token");
        $this->assertMailContains("/comments/delete/$token");
        $this->assertSame('unconfirmed', $this->row()->state);

        // Opening the link changes nothing: mail scanners do that.
        $this->get(self::BASE . "/$token");
        $this->assertResponseContains('Confirm comment');
        $this->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertSame('unconfirmed', $this->row()->state);

        $this->enableCsrfToken();
        $this->post(self::BASE . "/$token");
        $this->assertRedirect('/comments/confirmed/thing/first');
        $this->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertSame('pending', $this->row()->state);
        $this->assertMailCount(2);
        $this->assertMailSentTo('owner@example.test');

        // A second press is not a second waiting notice.
        $this->post(self::BASE . "/$token");
        $this->assertResponseOk();
        $this->assertResponseContains('waiting for approval');
        $this->assertMailCount(2);
    }

    public function testApprovedCommentsAreShownByTheThreadFinder(): void
    {
        $this->post(self::SEND, $this->form(['body' => 'Shown']));
        $this->enableCsrfToken();
        $this->post(self::BASE . '/' . $this->token());
        $this->assertSame('pending', $this->row()->state);
        $this->comments()->updateAll(['state' => Comment::APPROVED], []);

        $this->assertSame(['Shown'], array_column($this->comments()->thread('thing', 'first'), 'body'));
    }

    public function testDeleteLinkErases(): void
    {
        $this->post(self::SEND, $this->form());
        $token = $this->token();

        $this->get("/comments/delete/$token");
        $this->assertSame('Ann', $this->row()->name);
        $this->enableCsrfToken();
        $this->post("/comments/delete/$token");
        $this->assertResponseContains('Your comment is deleted');
        $row = $this->rawRow() ?? self::fail('The comment disappeared.');
        $this->assertSame('removed', $row['state']);
        $this->assertSame(['', '', ''], [$row['name'], $row['email'], $row['body']]);
    }

    public function testSpamGetsTheSameAnswerAndNoMail(): void
    {
        $this->post(self::SEND, $this->form(['website' => 'http://spam.test']));
        $this->assertRedirect('/comments/check-email/thing/first');
        $this->assertMailCount(0);
        $this->assertSame('spam', $this->row()->state);
    }

    public function testProblemsKeepWhatWasTyped(): void
    {
        $this->post(self::SEND, $this->form(['name' => 'ADMIN', 'email' => 'nope', 'body' => 'Keep me']));
        $this->assertResponseOk();
        $this->assertResponseContains('That name is taken.');
        $this->assertResponseContains('That email address does not look right.');
        $this->assertResponseContains('Keep me</textarea>');
        $this->assertSame(0, $this->comments()->find()->count());
    }

    public function testFivePerHour(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(self::SEND, $this->form(['email' => "n$i@example.test"]));
        }
        $this->post(self::SEND, $this->form(['email' => 'other@example.test']));
        $this->assertResponseContains('Too many comments');
        $this->assertSame(5, $this->comments()->find()->count());
    }

    public function testOldUnconfirmedAreGoneAndTheirLinksDead(): void
    {
        $this->post(self::SEND, $this->form());
        $this->comments()->updateAll(
            ['created' => DateTime::now()->subDays(8)],
            [],
        );

        $this->get(self::BASE . '/' . $this->token());
        $this->assertResponseCode(404);
        $this->post(self::SEND, $this->form(['email' => 'next@example.test']));
        $this->assertSame(['next@example.test'], array_column($this->rawRows(), 'email'));
    }

    public function testNothingTakesCommentsButAKnownThing(): void
    {
        $this->get('/comments/new/thing/nothing');
        $this->assertResponseCode(404);
        $this->post('/comments/new/other/first', $this->form());
        $this->assertResponseCode(404);
        $this->post(self::SEND . '?parent=999', $this->form());
        $this->assertResponseCode(404);
    }

    public function testQueuedMailIsSentByTheWorkersTask(): void
    {
        Configure::write('CommentAnything.queue', true);
        $this->post(self::SEND, $this->form());
        $this->assertMailCount(0);

        $job = $this->fetchTable('Queue.QueuedJobs')->find()
            ->where(['job_task' => 'TheMusicDev/CommentAnything.CommentMail'])
            ->orderByDesc('id')->firstOrFail();
        (new CommentMailTask())->run((array)$job->get('data'), (int)$job->get('id'));
        $this->assertMailSentTo('ann@example.test');
        $this->fetchTable('Queue.QueuedJobs')->deleteAll([]);
    }

    public function testASignedInUserIsTrustedOnlyFromThisSite(): void
    {
        // The form has no CSRF token: another site must not be able to post as them.
        Configure::write('CommentAnything.user', fn() => ['name' => 'Owner', 'email' => 'o@example.test', 'owner' => true]);

        $this->configRequest(['headers' => ['Sec-Fetch-Site' => 'cross-site']]);
        $this->post(self::SEND, $this->form());
        $this->assertSame(['Ann', 'unconfirmed'], [$this->row()->name, $this->row()->state]);

        $this->configRequest(['headers' => ['Sec-Fetch-Site' => 'same-origin']]);
        $this->post(self::SEND, $this->form(['body' => 'Mine']));
        $mine = array_values(array_filter(
            $this->comments()->find()->orderBy('id')->all()->toList(),
            fn($row) => $row->get('state') === Comment::APPROVED,
        ))[0];
        $this->assertSame(['Owner', 'approved', 1], [$mine->get('name'), $mine->get('state'), (int)$mine->get('is_owner')]);
        Configure::delete('CommentAnything.user');
    }

    /**
     * @param array<string, string> $changes Fields that differ.
     * @return array<string, string>
     */
    private function form(array $changes = []): array
    {
        return $changes + ['name' => 'Ann', 'email' => 'ann@example.test', 'body' => 'Hi', 'website' => '', 'seconds' => '20'];
    }

    /**
     * @return \TheMusicDev\CommentAnything\Model\Table\CommentsTable
     */
    private function comments()
    {
        /** @var \TheMusicDev\CommentAnything\Model\Table\CommentsTable $comments */
        $comments = $this->fetchTable('TheMusicDev/CommentAnything.Comments');

        return $comments;
    }

    /**
     * The full first row, hidden fields included. The entity hides `email`, `token` and `ip_hash` from every
     * serialization, on purpose; this is the one place tests read them, so they need not remember ->get().
     *
     * @return array<string, mixed>|null
     */
    private function rawRow(): ?array
    {
        /** @var array<string, mixed>|null $row */
        $row = $this->comments()->find()->enableHydration(false)->orderBy('id')->first();

        return $row ?? null;
    }

    /**
     * Every row, hidden fields included. See rawRow().
     *
     * @return array<int, array<string, mixed>>
     */
    private function rawRows(): array
    {
        /** @var array<int, array<string, mixed>> $rows */
        $rows = $this->comments()->find()->enableHydration(false)->orderBy('id')->all()->toList();

        return $rows;
    }

    /**
     * @return string
     */
    private function token(): string
    {
        $row = $this->rawRow() ?? self::fail('No comment was saved.');
        $this->assertArrayHasKey('token', $row);

        return (string)$row['token'];
    }

    /**
     * The first comment row; hidden fields (email, token, ip hash) only via ->get().
     *
     * @return \TheMusicDev\CommentAnything\Model\Entity\Comment
     */
    private function row(): Comment
    {
        /** @var \TheMusicDev\CommentAnything\Model\Entity\Comment $first */
        $first = $this->comments()->find()->orderBy('id')->firstOrFail();

        return $first;
    }

    private function deleteAll(): void
    {
        $this->comments()->deleteAll([]);
        $this->fetchTable('Queue.QueuedJobs')->deleteAll([]);
    }
}
