<?php


namespace App\ResourceLib\Helpers;

use App\Types\CustomUploadedFile;
use \Illuminate\Http\UploadedFile;

class FileHelper
{

    private UploadedFile|string|null $file;
    public CustomUploadedFile|null $newfile;
    private string $path;

    public function __construct(UploadedFile|string|null $file, string $path, string $fileType = 'image/')
    {
        $this->file = $file;
        $this->path = $path;
        $this->convert($file instanceof UploadedFile ? $file->getMimeType() : $fileType);
    }

    private function convert(string $fileType)
    {
        if ($this->file) {
            if ($this->file instanceof UploadedFile) {
                $fileName = ($this->generateRandomString(20)) . '_' . time() . '_' . ($this->file->getClientOriginalName());
                $this->newfile = new CustomUploadedFile($fileName, $this->path, $fileType);
            } else if (is_string($this->file)) {
                $this->newfile = new CustomUploadedFile(basename($this->file), $this->path);
            } else $this->newfile = null;
        } else $this->newfile = null;
    }


    public function saveInPublic(): bool
    {

        if ($this->newfile) {
            if ($this->file instanceof UploadedFile)
                $this->file->move($this->newfile->destinationPath, $this->newfile->name);
            if (file_exists($this->newfile->fullPath)) {
                return true;
            } else if (file_exists($this->newfile->trashPath)) {
                return $this->restore();
            } else return false;
        } else {
            return false;
        }
    }

    public function deleteFromPublic(): bool
    {
        if ($this->newfile) {
            if (file_exists($this->newfile->fullPath)) {
                if ($this->moveToTrash()) return true;
                else return false;
            } else return false;
        } else return true;
    }
    public function moveToTrash(): bool
    {
        if (file_exists($this->newfile->fullPath)) {
            if (rename($this->newfile->fullPath, $this->newfile->trashPath)) {
                return true;
            } else {
                return true;
            }
        } else {
            return false;
        }
    }
    public function restore(): bool
    {
        if ($this->newfile) {
            if (file_exists($this->newfile->trashPath)) {
                if (rename($this->newfile->trashPath, $this->newfile->fullPath)) {
                    return true;
                } else {
                    return false;
                }
            } else {
                return false;
            }
        } else  return false;
    }
    private function generateRandomString($length = 6)
    {
        $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $charactersLength = strlen($characters);
        $randomString = '';
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, $charactersLength - 1)];
        }
        return $randomString;
    }
}
