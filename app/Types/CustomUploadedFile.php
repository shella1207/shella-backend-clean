<?php

namespace App\Types;

use App\FilePaths\ImagePath;

class CustomUploadedFile
{
    public string $fullPath;
    public string $name;
    public string $destinationPath;
    public string $trashPath;
    public string $fileType;

    public function __construct(string $name, string|null $destinationPath = null, $fileType = 'image')
    {
        if ($destinationPath) {
            $this->destinationPath = ($destinationPath);
            $this->name =  basename($name);
            $this->fullPath = public_path($this->destinationPath . '/' . $name);
        } else {
            $this->name = basename($name);
            $this->destinationPath = dirname($name);
            $this->fullPath = $name;
        }
        $this->fileType = $fileType;
        $this->trashPath = base_path('trash/' . $this->name);
    }
}
