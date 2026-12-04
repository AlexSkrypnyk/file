<?php

declare(strict_types=1);

namespace AlexSkrypnyk\File\Tests\Unit;

use AlexSkrypnyk\File\File;
use AlexSkrypnyk\File\Replacer\Replacement;
use AlexSkrypnyk\File\Replacer\ReplacementInterface;
use AlexSkrypnyk\File\Replacer\Replacer;
use AlexSkrypnyk\PhpunitHelpers\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(Replacer::class)]
#[CoversClass(Replacement::class)]
final class ReplacerTest extends UnitTestCase {

  protected const string DIGEST = 'a81bbbf8298c0fa03ea29cdc473d45769f953675a81bbbf8298c0fa03ea29cdc';

  #[DataProvider('dataProviderVersionsPreset')]
  public function testVersionsPreset(string $name, string $input, string $expected, bool $expected_changed): void {
    $replacement = Replacer::create()->addVersionReplacements()->getReplacement($name);
    $this->assertInstanceOf(ReplacementInterface::class, $replacement, sprintf('Replacement "%s" not found', $name));

    $result = $replacement->apply($input);

    $this->assertSame($expected_changed, $result);
    $this->assertSame($expected, $input);
  }

  public static function dataProviderVersionsPreset(): \Iterator {
    yield 'integrity - sha512 hash, replaced' => [
      'integrity',
      'integrity="sha512-abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789+/abcdefghijklmnopqrstuv=="',
      'integrity="__INTEGRITY__"',
      TRUE,
    ];
    yield 'integrity - sha256 hash, not replaced' => [
      'integrity',
      'integrity="sha256-abcdef"',
      'integrity="sha256-abcdef"',
      FALSE,
    ];
    yield 'integrity - random string, not replaced' => [
      'integrity',
      'some random text',
      'some random text',
      FALSE,
    ];

    yield 'gha_digest_versioned - hash with version comment, replaced' => [
      'gha_digest_versioned',
      'uses: actions/checkout@a81bbbf8298c0fa03ea29cdc473d45769f953675 # v4.2.0',
      'uses: actions/checkout@__HASH__ # __VERSION__',
      TRUE,
    ];
    yield 'gha_digest_versioned - hash without comment, not replaced' => [
      'gha_digest_versioned',
      'uses: actions/checkout@a81bbbf8298c0fa03ea29cdc473d45769f953675',
      'uses: actions/checkout@a81bbbf8298c0fa03ea29cdc473d45769f953675',
      FALSE,
    ];

    yield 'gha_digest - hash only, replaced' => [
      'gha_digest',
      'uses: actions/checkout@a81bbbf8298c0fa03ea29cdc473d45769f953675',
      'uses: actions/checkout@__HASH__',
      TRUE,
    ];
    yield 'gha_digest - short hash, not replaced' => [
      'gha_digest',
      'uses: actions/checkout@a81bbbf',
      'uses: actions/checkout@a81bbbf',
      FALSE,
    ];

    yield 'hash_anchor - 40 char hash with #, replaced' => [
      'hash_anchor',
      'commit #a81bbbf8298c0fa03ea29cdc473d45769f953675',
      'commit #__HASH__',
      TRUE,
    ];
    yield 'hash_anchor - short hash with #, not replaced' => [
      'hash_anchor',
      'commit #a81bbbf',
      'commit #a81bbbf',
      FALSE,
    ];

    yield 'hash_at - 40 char hash with @, replaced' => [
      'hash_at',
      'ref @a81bbbf8298c0fa03ea29cdc473d45769f953675',
      'ref @__HASH__',
      TRUE,
    ];
    yield 'hash_at - short hash with @, not replaced' => [
      'hash_at',
      'ref @a81bbbf',
      'ref @a81bbbf',
      FALSE,
    ];

    yield 'json_version - semver in quotes, replaced' => [
      'json_version',
      '"version": "1.2.3"',
      '"version": "__VERSION__"',
      TRUE,
    ];
    yield 'json_version - caret version, replaced' => [
      'json_version',
      '"require": "^1.2.3"',
      '"require": "__VERSION__"',
      TRUE,
    ];
    yield 'json_version - tilde version, replaced' => [
      'json_version',
      '"require": "~1.2.3"',
      '"require": "__VERSION__"',
      TRUE,
    ];
    yield 'json_version - no quotes, not replaced' => [
      'json_version',
      'version: 1.2.3',
      'version: 1.2.3',
      FALSE,
    ];

    yield 'json_constraint_list - or list, replaced' => [
      'json_constraint_list',
      '"drush/drush": "^12 || ^13 || ^14",',
      '"drush/drush": "__VERSION__",',
      TRUE,
    ];
    yield 'json_constraint_list - full version part, replaced' => [
      'json_constraint_list',
      '"jangregor/phpstan-prophecy": "^1.0.2 || ^2",',
      '"jangregor/phpstan-prophecy": "__VERSION__",',
      TRUE,
    ];
    yield 'json_constraint_list - stability flag, replaced' => [
      'json_constraint_list',
      '"phpcompatibility/php-compatibility": "^9.3.5 || ^10@alpha",',
      '"phpcompatibility/php-compatibility": "__VERSION__",',
      TRUE,
    ];
    yield 'json_constraint_list - hyphenated prerelease, replaced' => [
      'json_constraint_list',
      '"some/package": "^1.2.3-beta-1 || ^2",',
      '"some/package": "__VERSION__",',
      TRUE,
    ];
    yield 'json_constraint_list - single pipe, replaced' => [
      'json_constraint_list',
      '"some/package": "^1.0|^2.0",',
      '"some/package": "__VERSION__",',
      TRUE,
    ];
    yield 'json_constraint_list - comma, replaced' => [
      'json_constraint_list',
      '"some/package": ">=1.0, <2.0",',
      '"some/package": "__VERSION__",',
      TRUE,
    ];
    yield 'json_constraint_list - space range, replaced' => [
      'json_constraint_list',
      '"php": ">=8.3 <9",',
      '"php": "__VERSION__",',
      TRUE,
    ];
    yield 'json_constraint_list - wildcard, replaced' => [
      'json_constraint_list',
      '"some/package": "1.x || 2.*",',
      '"some/package": "__VERSION__",',
      TRUE,
    ];
    yield 'json_constraint_list - single constraint, not replaced' => [
      'json_constraint_list',
      '"some/package": "^1.2.3",',
      '"some/package": "^1.2.3",',
      FALSE,
    ];
    yield 'json_constraint_list - license, not replaced' => [
      'json_constraint_list',
      '"license": "GPL-2.0-or-later",',
      '"license": "GPL-2.0-or-later",',
      FALSE,
    ];
    yield 'json_constraint_list - text with numbers, not replaced' => [
      'json_constraint_list',
      '"description": "Supports 2 or 3 sites",',
      '"description": "Supports 2 or 3 sites",',
      FALSE,
    ];

    yield 'docker_digest - numeric tag with digest, replaced' => [
      'docker_digest',
      'image: nginx/nginx:1.21.0@sha256:' . self::DIGEST,
      'image: nginx/nginx:1.21.0@__HASH__',
      TRUE,
    ];
    yield 'docker_digest - named tag with digest, replaced' => [
      'docker_digest',
      'image: selenium/standalone-chromium:latest@sha256:' . self::DIGEST,
      'image: selenium/standalone-chromium:latest@__HASH__',
      TRUE,
    ];
    yield 'docker_digest - no tag with digest, replaced' => [
      'docker_digest',
      'FROM mcr.microsoft.com/devcontainers/php@sha256:' . self::DIGEST,
      'FROM mcr.microsoft.com/devcontainers/php@__HASH__',
      TRUE,
    ];
    yield 'docker_digest - short digest, not replaced' => [
      'docker_digest',
      'image: nginx/nginx@sha256:a81bbbf',
      'image: nginx/nginx@sha256:a81bbbf',
      FALSE,
    ];
    yield 'docker_digest - image without digest, not replaced' => [
      'docker_digest',
      'image: nginx/nginx:1.21.0',
      'image: nginx/nginx:1.21.0',
      FALSE,
    ];

    yield 'docker_tag - image with tag, replaced' => [
      'docker_tag',
      'image: nginx/nginx:1.21.0',
      'image: nginx/nginx:__VERSION__',
      TRUE,
    ];
    yield 'docker_tag - image with v prefix, replaced' => [
      'docker_tag',
      'image: myorg/myapp:v1.2.3',
      'image: myorg/myapp:__VERSION__',
      TRUE,
    ];
    yield 'docker_tag - image without tag, not replaced' => [
      'docker_tag',
      'image: nginx/nginx',
      'image: nginx/nginx',
      FALSE,
    ];
    yield 'docker_tag - latest tag, not replaced' => [
      'docker_tag',
      'image: nginx/nginx:latest',
      'image: nginx/nginx:latest',
      FALSE,
    ];

    yield 'docker_canary - canary tag, replaced' => [
      'docker_canary',
      'image: myorg/myapp:canary',
      'image: myorg/myapp:__VERSION__',
      TRUE,
    ];
    yield 'docker_canary - other tag, not replaced' => [
      'docker_canary',
      'image: myorg/myapp:latest',
      'image: myorg/myapp:latest',
      FALSE,
    ];

    yield 'gha_version - action with version, replaced' => [
      'gha_version',
      'uses: actions/setup-node@v4.0.0',
      'uses: actions/setup-node@__VERSION__',
      TRUE,
    ];
    yield 'gha_version - action with major only, replaced' => [
      'gha_version',
      'uses: actions/checkout@v4',
      'uses: actions/checkout@__VERSION__',
      TRUE,
    ];
    yield 'gha_version - action without version, not replaced' => [
      'gha_version',
      'uses: actions/checkout@main',
      'uses: actions/checkout@main',
      FALSE,
    ];

    yield 'node_version - version number, replaced' => [
      'node_version',
      'node-version: 20.10.0',
      'node-version: __VERSION__',
      TRUE,
    ];
    yield 'node_version - with v prefix, replaced' => [
      'node_version',
      'node-version: v18.0.0',
      'node-version: __VERSION__',
      TRUE,
    ];
    yield 'node_version - major only, replaced' => [
      'node_version',
      'node-version: 20',
      'node-version: __VERSION__',
      TRUE,
    ];

    yield 'runner_image - ubuntu with minor, replaced' => [
      'runner_image',
      'runs-on: ubuntu-26.04',
      'runs-on: ubuntu-__VERSION__',
      TRUE,
    ];
    yield 'runner_image - macos, replaced' => [
      'runner_image',
      'runs-on: macos-15',
      'runs-on: macos-__VERSION__',
      TRUE,
    ];
    yield 'runner_image - windows, replaced' => [
      'runner_image',
      'runs-on: windows-2025',
      'runs-on: windows-__VERSION__',
      TRUE,
    ];
    yield 'runner_image - matrix list, replaced' => [
      'runner_image',
      'os: [ubuntu-24.04, windows-2022]',
      'os: [ubuntu-__VERSION__, windows-__VERSION__]',
      TRUE,
    ];
    yield 'runner_image - ubuntu latest, replaced' => [
      'runner_image',
      'runs-on: ubuntu-latest',
      'runs-on: ubuntu-__VERSION__',
      TRUE,
    ];
    yield 'runner_image - macos latest, replaced' => [
      'runner_image',
      'runs-on: macos-latest',
      'runs-on: macos-__VERSION__',
      TRUE,
    ];
    yield 'runner_image - windows latest, replaced' => [
      'runner_image',
      'runs-on: windows-latest',
      'runs-on: windows-__VERSION__',
      TRUE,
    ];
    yield 'runner_image - other label after name, not replaced' => [
      'runner_image',
      'runs-on: ubuntu-arm',
      'runs-on: ubuntu-arm',
      FALSE,
    ];
    yield 'runner_image - other name, not replaced' => [
      'runner_image',
      'runs-on: debian-12',
      'runs-on: debian-12',
      FALSE,
    ];

    yield 'semver - basic version, replaced' => [
      'semver',
      'version 1.2.3',
      'version __VERSION__',
      TRUE,
    ];
    yield 'semver - with v prefix, replaced' => [
      'semver',
      'tag v1.2.3',
      'tag __VERSION__',
      TRUE,
    ];
    yield 'semver - with caret, replaced' => [
      'semver',
      'require ^1.2.3',
      'require __VERSION__',
      TRUE,
    ];
    yield 'semver - with tilde, replaced' => [
      'semver',
      'require ~1.2.3',
      'require __VERSION__',
      TRUE,
    ];
    yield 'semver - with prerelease, replaced' => [
      'semver',
      'version 1.2.3-beta.1',
      'version __VERSION__',
      TRUE,
    ];
    yield 'semver - two parts only, not replaced' => [
      'semver',
      'version 1.2',
      'version 1.2',
      FALSE,
    ];
    yield 'semver - single number, not replaced' => [
      'semver',
      'version 1',
      'version 1',
      FALSE,
    ];
    yield 'semver - stability flag, replaced' => [
      'semver',
      'require ^4.5.6@beta here',
      'require __VERSION__ here',
      TRUE,
    ];
    yield 'semver - end of sentence, replaced' => [
      'semver',
      'Requires 1.2.3.',
      'Requires __VERSION__.',
      TRUE,
    ];
    yield 'semver - after filename and period, replaced' => [
      'semver',
      'download package.1.2.3.tgz',
      'download package.__VERSION__.tgz',
      TRUE,
    ];
    yield 'semver - IPv4 all zeros, not replaced' => [
      'semver',
      'WEBSERVER_HOST: 0.0.0.0',
      'WEBSERVER_HOST: 0.0.0.0',
      FALSE,
    ];
    yield 'semver - IPv4 loopback, not replaced' => [
      'semver',
      'webserver_host=127.0.0.1',
      'webserver_host=127.0.0.1',
      FALSE,
    ];
    yield 'semver - IPv4 quoted, not replaced' => [
      'semver',
      "'172.17.0.1'",
      "'172.17.0.1'",
      FALSE,
    ];
    yield 'semver - IPv4 multi-digit parts in URL, not replaced' => [
      'semver',
      'http://192.168.10.20:8080',
      'http://192.168.10.20:8080',
      FALSE,
    ];
    yield 'semver - 4-part version, not replaced' => [
      'semver',
      'build 1.2.3.4',
      'build 1.2.3.4',
      FALSE,
    ];
  }

  #[DataProvider('dataProviderVersionReplacements')]
  public function testVersionReplacements(string $input, string $expected): void {
    $content = $input;

    Replacer::create()->addVersionReplacements()->replace($content);

    $this->assertSame($expected, $content);
  }

  public static function dataProviderVersionReplacements(): \Iterator {
    yield 'image digest on named tag' => [
      'image: selenium/standalone-chromium:latest@sha256:' . self::DIGEST,
      'image: selenium/standalone-chromium:latest@__HASH__',
    ];
    yield 'image digest on numeric tag' => [
      'image: ghcr.io/org/img-php8.3:5.3.0@sha256:' . self::DIGEST,
      'image: ghcr.io/org/img-php8.3:__VERSION__@__HASH__',
    ];
    yield 'image digest on no tag' => [
      'FROM mcr.microsoft.com/devcontainers/php@sha256:' . self::DIGEST,
      'FROM mcr.microsoft.com/devcontainers/php@__HASH__',
    ];
    yield 'image digest on numeric tag of unqualified image' => [
      'image: nginx:1.21.0@sha256:' . self::DIGEST,
      'image: nginx:__VERSION__@__HASH__',
    ];
    yield 'compact JSON constraint' => [
      '{"dep":"^1.2.3"}',
      '{"dep":"__VERSION__"}',
    ];
    yield 'compact JSON constraint list' => [
      '{"dep":"^1.0.2 || ^2"}',
      '{"dep":"__VERSION__"}',
    ];
    yield 'image on named tag without digest' => [
      'image: selenium/standalone-chromium:latest',
      'image: selenium/standalone-chromium:latest',
    ];
    yield 'runner label ubuntu' => [
      'runs-on: ubuntu-26.04',
      'runs-on: ubuntu-__VERSION__',
    ];
    yield 'runner label macos' => [
      'runs-on: macos-15',
      'runs-on: macos-__VERSION__',
    ];
    yield 'runner label windows' => [
      'runs-on: windows-2025',
      'runs-on: windows-__VERSION__',
    ];
    yield 'runner label latest' => [
      'runs-on: ubuntu-latest',
      'runs-on: ubuntu-__VERSION__',
    ];
    yield 'constraint list of majors' => [
      '"drush/drush": "^12 || ^13 || ^14",',
      '"drush/drush": "__VERSION__",',
    ];
    yield 'constraint list of minors' => [
      '"phpunit/phpunit": "^9.6 || ^10.5 || ^11",',
      '"phpunit/phpunit": "__VERSION__",',
    ];
    yield 'constraint list with full version' => [
      '"jangregor/phpstan-prophecy": "^1.0.2 || ^2",',
      '"jangregor/phpstan-prophecy": "__VERSION__",',
    ];
    yield 'constraint list with stability flag' => [
      '"phpcompatibility/php-compatibility": "^9.3.5 || ^10@alpha",',
      '"phpcompatibility/php-compatibility": "__VERSION__",',
    ];
    yield 'constraint range' => [
      '"php": ">=8.3 <9",',
      '"php": "__VERSION__",',
    ];
    yield 'license' => [
      '"license": "GPL-2.0-or-later",',
      '"license": "GPL-2.0-or-later",',
    ];
    yield 'IPv4 all zeros' => [
      'WEBSERVER_HOST: 0.0.0.0',
      'WEBSERVER_HOST: 0.0.0.0',
    ];
    yield 'IPv4 loopback' => [
      'webserver_host=127.0.0.1',
      'webserver_host=127.0.0.1',
    ];
    yield 'IPv4 quoted' => [
      "'172.17.0.1'",
      "'172.17.0.1'",
    ];
    yield 'IPv4 in URL' => [
      'http://192.168.10.20:8080',
      'http://192.168.10.20:8080',
    ];
    yield 'semver in prose' => [
      'Requires 1.2.3 or later.',
      'Requires __VERSION__ or later.',
    ];
    yield 'semver with prerelease and stability flag' => [
      'Tag v1.2.3-rc.1 and ^4.5.6@beta here',
      'Tag __VERSION__ and __VERSION__ here',
    ];
    yield 'two-part version' => [
      'php-version: 8.3',
      'php-version: 8.3',
    ];
    yield 'major with stability flag' => [
      'drupal-version: 11@beta',
      'drupal-version: 11@beta',
    ];
    yield 'every kind of value in 1 file' => [
      implode("\n", [
        'runs-on: ubuntu-24.04',
        'uses: actions/checkout@a81bbbf8298c0fa03ea29cdc473d45769f953675 # v4.2.0',
        'node-version: 20.10.0',
        'image: selenium/standalone-chromium:latest@sha256:' . self::DIGEST,
        '"drush/drush": "^12 || ^13",',
        '"php": "^8.3",',
        'Requires 1.2.3 or later.',
      ]),
      implode("\n", [
        'runs-on: ubuntu-__VERSION__',
        'uses: actions/checkout@__HASH__ # __VERSION__',
        'node-version: __VERSION__',
        'image: selenium/standalone-chromium:latest@__HASH__',
        '"drush/drush": "__VERSION__",',
        '"php": "__VERSION__",',
        'Requires __VERSION__ or later.',
      ]),
    ];
  }

  public function testCreate(): void {
    $replacer = Replacer::create();

    $this->assertInstanceOf(Replacer::class, $replacer);
    $this->assertSame([], $replacer->getReplacements());
  }

  public function testMaxReplacementsDefault(): void {
    $replacer = Replacer::create();

    $this->assertSame(0, $replacer->getMaxReplacements());
  }

  public function testSetMaxReplacements(): void {
    $replacer = Replacer::create();

    $result = $replacer->setMaxReplacements(10);

    $this->assertSame($replacer, $result);
    $this->assertSame(10, $replacer->getMaxReplacements());
  }

  public function testAddReplacement(): void {
    $replacer = Replacer::create();
    $replacement = Replacement::create('test', '/foo/', 'bar');

    $result = $replacer->addReplacement($replacement);

    $this->assertSame($replacer, $result);
    $this->assertTrue($replacer->hasReplacement('test'));
    $this->assertSame($replacement, $replacer->getReplacement('test'));
  }

  public function testRemoveReplacement(): void {
    $replacer = Replacer::create()
      ->addReplacement(Replacement::create('test', '/foo/', 'bar'));

    $result = $replacer->removeReplacement('test');

    $this->assertSame($replacer, $result);
    $this->assertFalse($replacer->hasReplacement('test'));
  }

  public function testGetReplacementNotFound(): void {
    $replacer = Replacer::create();

    $this->assertNotInstanceOf(ReplacementInterface::class, $replacer->getReplacement('nonexistent'));
  }

  public function testReplace(): void {
    $replacer = Replacer::create()
      ->addReplacement(Replacement::create('test', '/foo/', 'bar'));

    $content = 'foo baz foo';
    $result = $replacer->replace($content);

    $this->assertTrue($result);
    $this->assertSame('bar baz bar', $content);
  }

  public function testReplaceNoChange(): void {
    $replacer = Replacer::create()
      ->addReplacement(Replacement::create('test', '/nonexistent/', 'bar'));

    $content = 'foo baz foo';
    $result = $replacer->replace($content);

    $this->assertFalse($result);
    $this->assertSame('foo baz foo', $content);
  }

  public function testReplaceWithMaxReplacements(): void {
    $replacer = Replacer::create()
      ->setMaxReplacements(2)
      ->addReplacement(Replacement::create('r1', '/a/', 'A'))
      ->addReplacement(Replacement::create('r2', '/b/', 'B'))
      ->addReplacement(Replacement::create('r3', '/c/', 'C'))
      ->addReplacement(Replacement::create('r4', '/d/', 'D'));

    $content = 'a b c d';
    $replacer->replace($content);

    $this->assertSame('A B c d', $content);
  }

  public function testReplaceWithMaxReplacementsOverride(): void {
    $replacer = Replacer::create()
      ->setMaxReplacements(2)
      ->addReplacement(Replacement::create('r1', '/a/', 'A'))
      ->addReplacement(Replacement::create('r2', '/b/', 'B'))
      ->addReplacement(Replacement::create('r3', '/c/', 'C'));

    $content = 'a b c';
    $replacer->replace($content, 3);

    $this->assertSame('A B C', $content);
  }

  public function testReplaceWithUnlimitedReplacements(): void {
    $replacer = Replacer::create()
      ->setMaxReplacements(0)
      ->addReplacement(Replacement::create('r1', '/a/', 'A'))
      ->addReplacement(Replacement::create('r2', '/b/', 'B'))
      ->addReplacement(Replacement::create('r3', '/c/', 'C'))
      ->addReplacement(Replacement::create('r4', '/d/', 'D'))
      ->addReplacement(Replacement::create('r5', '/e/', 'E'));

    $content = 'a b c d e';
    $replacer->replace($content);

    $this->assertSame('A B C D E', $content);
  }

  public function testReplaceInDir(): void {
    $before_dir = self::$fixtures . '/replacer/before';
    $after_dir = self::$fixtures . '/replacer/after';
    $temp_dir = self::$tmp . '/replacer_test';

    File::copy($before_dir, $temp_dir);

    $replacer = Replacer::create()->addVersionReplacements()->setMaxReplacements(0);

    $result = $replacer->replaceInDir($temp_dir);

    $this->assertSame($replacer, $result);
    $this->assertDirectoriesIdentical($after_dir, $temp_dir);
  }

  public function testReplaceInDirWithIgnorePaths(): void {
    $temp_dir = self::$tmp . '/replacer_ignore_test';
    $ignored_dir = $temp_dir . '/ignored';

    File::mkdir($temp_dir);
    File::mkdir($ignored_dir);

    file_put_contents($temp_dir . '/root.txt', 'version 1.2.3');
    file_put_contents($ignored_dir . '/ignored.txt', 'version 4.5.6');

    $replacer = Replacer::create()->addVersionReplacements()->setMaxReplacements(0);

    $result = $replacer->replaceInDir($temp_dir, [$ignored_dir]);

    $this->assertSame($replacer, $result);
    $this->assertSame('version __VERSION__', file_get_contents($temp_dir . '/root.txt'));
    $this->assertSame('version 4.5.6', file_get_contents($ignored_dir . '/ignored.txt'));
  }

  public function testAddExclusionsAppliesToAllRules(): void {
    $replacer = Replacer::create()
      ->addReplacement(Replacement::create('r1', '/\d+\.\d+\.\d+/', '__V1__'))
      ->addReplacement(Replacement::create('r2', '/v\d+/', '__V2__'))
      ->addExclusions(['/^0\./']);

    $this->assertCount(1, $replacer->getReplacement('r1')?->getExclusions() ?? []);
    $this->assertCount(1, $replacer->getReplacement('r2')?->getExclusions() ?? []);

    $content = '1.2.3 0.0.1 v1';
    $replacer->replace($content);

    $this->assertSame('__V1__ 0.0.1 __V2__', $content);
  }

  public function testAddExclusionsAppliesToSpecificRule(): void {
    $replacer = Replacer::create()
      ->addReplacement(Replacement::create('r1', '/\d+\.\d+\.\d+/', '__V1__'))
      ->addReplacement(Replacement::create('r2', '/v\d+/', '__V2__'))
      ->addExclusions(['/^0\./'], 'r1');

    $this->assertCount(1, $replacer->getReplacement('r1')?->getExclusions() ?? []);
    $this->assertCount(0, $replacer->getReplacement('r2')?->getExclusions() ?? []);

    $content = '1.2.3 0.0.1';
    $replacer->replace($content);

    $this->assertSame('__V1__ 0.0.1', $content);
  }

  public function testAddExclusionsClearsAllExclusions(): void {
    $replacer = Replacer::create()
      ->addReplacement(Replacement::create('r1', '/a/', 'A'))
      ->addReplacement(Replacement::create('r2', '/b/', 'B'))
      ->addExclusions(['/pattern1/', '/pattern2/']);

    $this->assertCount(2, $replacer->getReplacement('r1')?->getExclusions() ?? []);
    $this->assertCount(2, $replacer->getReplacement('r2')?->getExclusions() ?? []);

    $result = $replacer->addExclusions([]);

    $this->assertSame($replacer, $result);
    $this->assertCount(0, $replacer->getReplacement('r1')?->getExclusions() ?? []);
    $this->assertCount(0, $replacer->getReplacement('r2')?->getExclusions() ?? []);
  }

  public function testAddExclusionsClearsSpecificRuleExclusions(): void {
    $replacer = Replacer::create()
      ->addReplacement(Replacement::create('r1', '/a/', 'A'))
      ->addReplacement(Replacement::create('r2', '/b/', 'B'))
      ->addExclusions(['/pattern/']);

    $this->assertCount(1, $replacer->getReplacement('r1')?->getExclusions() ?? []);
    $this->assertCount(1, $replacer->getReplacement('r2')?->getExclusions() ?? []);

    $replacer->addExclusions([], 'r1');

    $this->assertCount(0, $replacer->getReplacement('r1')?->getExclusions() ?? []);
    $this->assertCount(1, $replacer->getReplacement('r2')?->getExclusions() ?? []);
  }

  public function testAddExclusionsThrowsOnNonexistentName(): void {
    $replacer = Replacer::create()
      ->addReplacement(Replacement::create('existing', '/a/', 'A'));

    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('Replacement "nonexistent" does not exist.');

    $replacer->addExclusions(['/pattern/'], 'nonexistent');
  }

  public function testAddExclusionsReturnsSelf(): void {
    $replacer = Replacer::create()
      ->addReplacement(Replacement::create('test', '/a/', 'A'));

    $result = $replacer->addExclusions(['/pattern/']);

    $this->assertSame($replacer, $result);
  }

  public function testAddExclusionsWithMixedTypes(): void {
    $callback = fn(string $match): bool => $match === '9.9.9';

    $replacer = Replacer::create()
      ->addReplacement(Replacement::create('test', '/\d+\.\d+\.\d+/', '__VERSION__'))
      ->addExclusions([
        // Regex.
        '/^0\./',
        // Exact string.
        '1.0.0',
        // Callback.
        $callback,
      ]);

    $content = '0.0.1 1.0.0 1.2.3 9.9.9 2.0.0';
    $replacer->replace($content);

    $this->assertSame('0.0.1 1.0.0 __VERSION__ 9.9.9 __VERSION__', $content);
  }

  public function testAddExclusionsIntegrationWithVersionsPreset(): void {
    $replacer = Replacer::create()
      ->addVersionReplacements()
      ->setMaxReplacements(0)
      ->addExclusions(['/^0\.0\./'], 'semver');

    $content = 'versions: 1.2.3, 0.0.1, 2.0.0';
    $replacer->replace($content);

    $this->assertSame('versions: __VERSION__, 0.0.1, __VERSION__', $content);
  }

  public function testAddExclusionsChaining(): void {
    $replacer = Replacer::create()
      ->addReplacement(Replacement::create('test', '/\d+\.\d+\.\d+/', '__VERSION__'))
      ->addExclusions(['/^0\./'])
      ->addExclusions(['1.0.0'], 'test');

    $exclusions = $replacer->getReplacement('test')?->getExclusions() ?? [];

    $this->assertCount(2, $exclusions);
  }

  public function testAddExclusionsWithIpAddress(): void {
    $replacer = Replacer::create()
      ->addVersionReplacements()
      ->setMaxReplacements(0)
      ->addExclusions(['127.0.0.1']);

    $content = 'version: 1.2.3, localhost: 127.0.0.1';
    $replacer->replace($content);

    $this->assertSame('version: __VERSION__, localhost: 127.0.0.1', $content);
  }

  /**
   * Assert that two directories have identical file contents.
   *
   * @param string $expected
   *   Path to directory with expected contents.
   * @param string $actual
   *   Path to directory with actual contents.
   */
  protected function assertDirectoriesIdentical(string $expected, string $actual): void {
    $expected_files = $this->getRelativeFiles($expected);
    $actual_files = $this->getRelativeFiles($actual);

    $this->assertSame(
      $expected_files,
      $actual_files,
      'Directory file lists do not match.'
    );

    foreach ($expected_files as $file) {
      $expected_content = file_get_contents($expected . DIRECTORY_SEPARATOR . $file);
      $actual_content = file_get_contents($actual . DIRECTORY_SEPARATOR . $file);

      $this->assertSame(
        $expected_content,
        $actual_content,
        sprintf('File contents do not match: %s', $file)
      );
    }
  }

  /**
   * Get list of files in a directory with relative paths.
   *
   * @param string $directory
   *   Directory to scan.
   *
   * @return array<string>
   *   Sorted list of relative file paths.
   */
  protected function getRelativeFiles(string $directory): array {
    $files = File::scandir($directory);
    $relative = [];

    foreach ($files as $file) {
      $relative[] = substr($file, strlen($directory) + 1);
    }

    sort($relative);

    return $relative;
  }

}
