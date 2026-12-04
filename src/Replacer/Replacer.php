<?php

declare(strict_types=1);

namespace AlexSkrypnyk\File\Replacer;

use AlexSkrypnyk\File\File;

/**
 * Replaces content patterns in directory files.
 *
 * Provides fluent builder API for configuring replacement patterns.
 * Useful for normalizing volatile content (versions, hashes, timestamps)
 * before snapshot comparison or update.
 *
 * @phpstan-consistent-constructor
 */
class Replacer implements ReplacerInterface {

  /**
   * Named replacements.
   *
   * @var array<string, \AlexSkrypnyk\File\Replacer\ReplacementInterface>
   */
  protected array $replacements = [];

  /**
   * Maximum number of successful replacements before stopping (0 = unlimited).
   */
  protected int $maxReplacements = 0;

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public static function create(): static {
    return new static();
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function addVersionReplacements(): static {
    // SRI integrity hashes.
    $this->addReplacement(Replacement::create('integrity', '/sha512\-[A-Za-z0-9+\/]{86}={0,2}/', Replacement::INTEGRITY));
    // GitHub Actions with digests and version comments.
    $this->addReplacement(Replacement::create('gha_digest_versioned', '/([\w.-]+\/[\w.-]+)@[a-f0-9]{40}\s*#\s*v\d+(?:\.\d+)*/', '${1}@' . Replacement::HASH . ' # ' . Replacement::VERSION));
    // GitHub Actions with digests (no version comments).
    $this->addReplacement(Replacement::create('gha_digest', '/([\w.-]+\/[\w.-]+)@[a-f0-9]{40}/', '${1}@' . Replacement::HASH));
    // Git commit hashes (prefixed with #).
    $this->addReplacement(Replacement::create('hash_anchor', '/#[a-fA-F0-9]{39,40}/', '#' . Replacement::HASH));
    // Git commit hashes (prefixed with @).
    $this->addReplacement(Replacement::create('hash_at', '/@[a-fA-F0-9]{39,40}/', '@' . Replacement::HASH));
    // composer.json and package.json versions.
    $this->addReplacement(Replacement::create('json_version', '/"(\s*:\s*)"(?:\^|~|>=|<=)?\d+(?:\.\d+){0,2}(?:(?:-|@)[\w.-]+)?"/', '"${1}"' . Replacement::VERSION . '"'));
    // composer.json and package.json constraint lists, such as "^1 || ^2".
    $constraint = '(?:\^|~|>=|<=|!=|>|<|=)?v?\d+(?:\.(?:\d+|x|\*))*(?:-[\w.-]+)?(?:@\w+)?';
    $this->addReplacement(Replacement::create('json_constraint_list', '/"(\s*:\s*)"' . $constraint . '(?:(?:\s*\|\|?\s*|\s*,\s*|\s+)' . $constraint . ')+"/', '"${1}"' . Replacement::VERSION . '"'));
    // Docker image digests on any tag or on no tag (must be added before
    // 'docker_tag', which then replaces a numeric tag).
    $this->addReplacement(Replacement::create('docker_digest', '/@sha256:[a-f0-9]{64}/', '@' . Replacement::HASH));
    // Docker image tags.
    $this->addReplacement(Replacement::create('docker_tag', '/([\w.-]+\/[\w.-]+:)(?:v)?\d+(?:\.\d+){0,2}(?:-[\w.-]+)?/', '${1}' . Replacement::VERSION));
    // Docker canary tags.
    $this->addReplacement(Replacement::create('docker_canary', '/([\w.-]+\/[\w.-]+:)canary$/m', '${1}' . Replacement::VERSION));
    // GitHub Actions versions.
    $this->addReplacement(Replacement::create('gha_version', '/([\w.-]+\/[\w.-]+)@(?:v)?\d+(?:\.\d+){0,2}(?:-[\w.-]+)?/', '${1}@' . Replacement::VERSION));
    // Node version in workflows.
    $this->addReplacement(Replacement::create('node_version', '/(node-version:\s)(?:v)?\d+(?:\.\d+){0,2}(?:-[\w.-]+)?/', '${1}' . Replacement::VERSION));
    // GitHub Actions runner labels.
    $this->addReplacement(Replacement::create('runner_image', '/\b(ubuntu|macos|windows)-(?:\d+(?:\.\d+)?|latest)\b/', '${1}-' . Replacement::VERSION));
    // Catch-all semver pattern. The lookarounds reject a match inside a
    // longer dotted number, so IPv4 addresses are left as is. A stability
    // flag starts with a letter, so an '@__HASH__' placeholder is kept.
    $this->addReplacement(Replacement::create('semver', '/(?<!\d\.)(?<!\d)(?:\^|~)?v?\d+\.\d+\.\d+(?!\.?\d)(?:-[\w.-]+|@[a-zA-Z][\w.-]*)?/'));

    return $this;
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function addReplacement(ReplacementInterface $replacement): static {
    $this->replacements[$replacement->getName()] = $replacement;

    return $this;
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function removeReplacement(string $name): static {
    unset($this->replacements[$name]);

    return $this;
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function hasReplacement(string $name): bool {
    return isset($this->replacements[$name]);
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function getReplacement(string $name): ?ReplacementInterface {
    return $this->replacements[$name] ?? NULL;
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function getReplacements(): array {
    return $this->replacements;
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function setMaxReplacements(int $max): static {
    $this->maxReplacements = $max;

    return $this;
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function getMaxReplacements(): int {
    return $this->maxReplacements;
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function replace(string &$content, ?int $max_replacements = NULL): bool {
    $max = $max_replacements ?? $this->maxReplacements;
    $replaced = 0;

    foreach ($this->replacements as $replacement) {
      if ($replacement->apply($content)) {
        $replaced++;
      }

      if ($max > 0 && $replaced >= $max) {
        break;
      }
    }

    return $replaced > 0;
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function replaceInDir(string $directory, array $ignore_paths = []): static {
    $files = File::scandir($directory, $ignore_paths);

    foreach ($files as $file) {
      // @codeCoverageIgnoreStart
      if (!is_file($file)) {
        continue;
      }
      if (!is_readable($file)) {
        continue;
      }
      if (!is_writable($file)) {
        continue;
      }
      // @codeCoverageIgnoreEnd
      $content = File::read($file);

      $was_replaced = $this->replace($content);

      if ($was_replaced) {
        File::dump($file, $content);
      }
    }

    return $this;
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function addExclusions(array $matchers, ?string $name = NULL): static {
    if ($name !== NULL && !$this->hasReplacement($name)) {
      throw new \InvalidArgumentException(
        sprintf('Replacement "%s" does not exist.', $name)
      );
    }

    $targets = $name !== NULL
      ? [$this->replacements[$name]]
      : $this->replacements;

    if ($matchers === []) {
      foreach ($targets as $replacement) {
        $replacement->clearExclusions();
      }

      return $this;
    }

    foreach ($targets as $replacement) {
      foreach ($matchers as $matcher) {
        $replacement->addExclusion($matcher);
      }
    }

    return $this;
  }

}
