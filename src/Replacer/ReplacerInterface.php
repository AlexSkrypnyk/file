<?php

declare(strict_types=1);

namespace AlexSkrypnyk\File\Replacer;

/**
 * Interface for content replacement in directories.
 */
interface ReplacerInterface {

  /**
   * Create a new replacer instance.
   *
   * @return static
   *   A new replacer instance.
   */
  public static function create(): static;

  /**
   * Add version normalization replacement patterns.
   *
   * Adds preset patterns for normalizing semver versions, git hashes,
   * SRI integrity hashes, Docker image tags and digests, GitHub Actions
   * versions and runner labels, JSON version constraints, etc.
   *
   * Rules run in the order they are added. With a replacement limit set,
   * rules after the limit is reached do not run.
   *
   * @return static
   *   The replacer instance for chaining.
   */
  public function addVersionReplacements(): static;

  /**
   * Add a replacement (replaces if name already exists).
   *
   * @param \AlexSkrypnyk\File\Replacer\ReplacementInterface $replacement
   *   The replacement to add.
   *
   * @return static
   *   The replacer instance for chaining.
   */
  public function addReplacement(ReplacementInterface $replacement): static;

  /**
   * Remove a replacement by name.
   *
   * @param string $name
   *   Replacement name to remove.
   *
   * @return static
   *   The replacer instance for chaining.
   */
  public function removeReplacement(string $name): static;

  /**
   * Check if a replacement exists.
   *
   * @param string $name
   *   Replacement name to check.
   *
   * @return bool
   *   TRUE if replacement exists.
   */
  public function hasReplacement(string $name): bool;

  /**
   * Get a replacement by name.
   *
   * @param string $name
   *   Replacement name.
   *
   * @return \AlexSkrypnyk\File\Replacer\ReplacementInterface|null
   *   The replacement or NULL if not found.
   */
  public function getReplacement(string $name): ?ReplacementInterface;

  /**
   * Get all configured replacements.
   *
   * @return array<string, \AlexSkrypnyk\File\Replacer\ReplacementInterface>
   *   All replacements keyed by name.
   */
  public function getReplacements(): array;

  /**
   * Set the maximum number of successful replacements before stopping.
   *
   * The limit counts rules that matched, not individual matches.
   *
   * @param int $max
   *   Maximum replacements (0 = unlimited, the default).
   *
   * @return static
   *   The replacer instance for chaining.
   */
  public function setMaxReplacements(int $max): static;

  /**
   * Get the maximum number of replacements.
   *
   * @return int
   *   Maximum replacements (0 = unlimited).
   */
  public function getMaxReplacements(): int;

  /**
   * Apply all replacements to a string content.
   *
   * @param string $content
   *   The content to process (passed by reference).
   * @param int|null $max_replacements
   *   Optional override for max replacements (NULL uses instance default).
   *
   * @return bool
   *   TRUE if any replacement was made, FALSE otherwise.
   */
  public function replace(string &$content, ?int $max_replacements = NULL): bool;

  /**
   * Apply all replacements to files in a directory.
   *
   * @param string $directory
   *   The directory to process.
   * @param array<string> $ignore_paths
   *   Paths to ignore during scanning.
   *
   * @return static
   *   The replacer instance for chaining.
   */
  public function replaceInDir(string $directory, array $ignore_paths = []): static;

  /**
   * Add exclusions to replacement rules.
   *
   * @param array<string|\Closure> $matchers
   *   Exclusion patterns or callbacks. Each can be:
   *   - Regex pattern (string starting with a /, #, ~, @ or % delimiter)
   *   - Plain string (excludes a match the string starts with)
   *   - Callback: fn(string $match): bool (return TRUE to exclude)
   *   Empty array clears exclusions from targeted rules.
   * @param string|null $name
   *   Target specific replacement by name, or NULL for all.
   *
   * @return static
   *   The replacer instance for chaining.
   *
   * @throws \InvalidArgumentException
   *   If named replacement does not exist.
   */
  public function addExclusions(array $matchers, ?string $name = NULL): static;

}
