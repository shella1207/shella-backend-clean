<?php

namespace App\Providers;

use BeyondCode\LaravelWebSockets\Apps\AppProvider;
use Illuminate\Support\ServiceProvider;
use Ratchet\ConnectionInterface;
use Ratchet\WebSocket\MessageComponentInterface;

class WebSocketServiceProvider extends ServiceProvider implements MessageComponentInterface
{
    protected $clients;
    public function __construct(){
$this->clients = new \SplObjectStorage;
    }
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton(AppProvider::class,function(){
            return new \BeyondCode\LaravelWebSockets\Apps\ConfigAppProvider;
        });
        }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
    public function onOpen(ConnectionInterface $conn)
    {
        $this->clients->attach($conn);
        echo "New connection! ({$conn->resourceId})\n";
    }
    public function onMessage(ConnectionInterface $from, $msg){

    }
    public function onClose(ConnectionInterface $conn){
        $this->clients->detach($conn);
        echo "Connection {$conn->resourceId} has disconnected\n";
    }
    public function onError(ConnectionInterface $conn, \Exception $e){
        {

        }
    }

    protected  function handleSubscrip(ConnectionInterface $conn, $data){

    }
    protected  function handleNewMessage($data){
        
    }
    protected  function handelGetConversations(ConnectionInterface $conn, $data){

    }
    protected function handleSearchConversations(ConnectionInterface $conn, $data){
        
    }
    protected function handleGetMessages(ConnectionInterface $conn, $data){
        
    }


}
