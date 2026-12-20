<?php

namespace App;

use Illuminate\Contracts\Translation\Loader;

/** Reads the shipped JSON dictionaries, then lays the institution's reviewed texts over them. */
final class DictionaryLoader implements Loader
{
    public function __construct(private Loader $files) {}

    public function load($locale, $group, $namespace = null)
    {
        $lines = $this->files->load($locale, $group, $namespace);

        return $group === '*' && $namespace === '*' && $locale !== 'en' ? array_merge($lines, Dictionary::reviewed($locale)) : $lines;
    }

    public function addNamespace($namespace, $hint)
    {
        $this->files->addNamespace($namespace, $hint);
    }

    public function addJsonPath($path)
    {
        $this->files->addJsonPath($path);
    }

    public function namespaces()
    {
        return $this->files->namespaces();
    }
}
