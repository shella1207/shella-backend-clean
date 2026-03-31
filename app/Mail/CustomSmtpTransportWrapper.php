<?php

namespace App\Mail;

use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;

class CustomSmtpTransportWrapper extends EsmtpTransport
{
    /**
     * Override to set SSL context options before stream initialization
     */
    protected function doHeloCommand(): void
    {
        // Set SSL context on the stream before connecting
        $this->setStreamContextOptions();
        
        // Call parent method which will initialize the stream
        parent::doHeloCommand();
    }
    
    /**
     * Set SSL context options on the SocketStream
     */
    private function setStreamContextOptions(): void
    {
        try {
            $reflection = new \ReflectionClass($this);
            
            // Get the stream property
            if ($reflection->hasProperty('stream')) {
                $streamProperty = $reflection->getProperty('stream');
                $streamProperty->setAccessible(true);
                $stream = $streamProperty->getValue($this);
                
                if ($stream instanceof SocketStream) {
                    $streamReflection = new \ReflectionClass($stream);
                    
                    if ($streamReflection->hasProperty('streamContextOptions')) {
                        $optionsProperty = $streamReflection->getProperty('streamContextOptions');
                        $optionsProperty->setAccessible(true);
                        
                        $existingOptions = $optionsProperty->getValue($stream) ?? [];
                        $existingOptions['ssl'] = [
                            'verify_peer' => false,
                            'verify_peer_name' => false,
                            'allow_self_signed' => true,
                        ];
                        
                        $optionsProperty->setValue($stream, $existingOptions);
                    }
                }
            }
        } catch (\Exception $e) {
            // Silently fail - default context should still work
        }
    }
}
