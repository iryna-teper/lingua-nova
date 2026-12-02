<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

final class FileUploader
{
    /** @var array<string, string> */
    private array $directories;

    public function __construct(
        private SluggerInterface $slugger,
        #[Autowire('%courses_images_directory%')] string $coursesDir,
        #[Autowire('%programs_directory%')] string $programsDir,
        #[Autowire('%news_images_directory%')] string $newsDir,
        #[Autowire('%users_images_directory%')] string $usersDir,
    ) {
        $this->directories = [
            'courses' => $coursesDir,
            'programs' => $programsDir,
            'news' => $newsDir,
            'users' => $usersDir,
        ];
    }

    /**
     * @throws FileException
     */
    public function upload(UploadedFile $file, string $target): string
    {
        $targetDirectory = $this->getDirectory($target);

        $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = $this->slugger->slug($originalFilename)->lower()->toString();
        $extension = $file->guessExtension() ?? $file->getClientOriginalExtension() ?: 'bin';
        $newFilename = sprintf('%s-%s.%s', $safeFilename, uniqid(), $extension);

        $file->move($targetDirectory, $newFilename);

        return $newFilename;
    }

    public function remove(?string $filename, string $target): void
    {
        if (!$filename) {
            return;
        }

        $filePath = $this->getDirectory($target) . DIRECTORY_SEPARATOR . $filename;
        if (is_file($filePath)) {
            @unlink($filePath);
        }
    }

    private function getDirectory(string $target): string
    {
        if (!isset($this->directories[$target])) {
            throw new \InvalidArgumentException(sprintf('Dossier de téléversement inconnu : "%s".', $target));
        }

        return $this->directories[$target];
    }
}