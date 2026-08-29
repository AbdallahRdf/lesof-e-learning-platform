<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Exchange\AMQPExchangeType;

class SetupRabbitMQTopology extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rabbitmq:setup-topology';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Declare RabbitMQ exchanges, queues, and bindings';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $connection = new AMQPStreamConnection(
            config('queue.connections.rabbitmq.hosts.0.host'),
            config('queue.connections.rabbitmq.hosts.0.port'),
            config('queue.connections.rabbitmq.hosts.0.user'),
            config('queue.connections.rabbitmq.hosts.0.password'),
            config('queue.connections.rabbitmq.hosts.0.vhost'),
        );

        $channel = $connection->channel();

        // Declare main exchange
        $channel->exchange_declare('lesof.events', AMQPExchangeType::TOPIC, false, true, false);

        // Declare failed/DLQ exchange
        $channel->exchange_declare('lesof.events.failed', AMQPExchangeType::TOPIC, false, true, false);

        // Declare main queue (durable)
        $channel->queue_declare('notification_service_queue', false, true, false, false);

        // Declare DLQ
        $channel->queue_declare('failed.notification_service_queue', false, true, false, false);

        // Bind main queue to main exchange with wildcard routing key
        $channel->queue_bind('notification_service_queue', 'lesof.events', 'auth.account.password_reset_requested');
        $channel->queue_bind('notification_service_queue', 'lesof.events', 'course.certificate.issued');

        $channel->queue_bind('notification_service_queue', 'lesof.events', 'payment.payment.failed');
        $channel->queue_bind('notification_service_queue', 'lesof.events', 'course.enrollment.created.payment');
        $channel->queue_bind('notification_service_queue', 'lesof.events', 'contest.access.granted.payment');
        $channel->queue_bind('notification_service_queue', 'lesof.events', 'auth.account.created');

        // Bind DLQ to failed exchange
        $channel->queue_bind('failed.notification_service_queue', 'lesof.events.failed', 'failed.notification_service_queue');

        $channel->close();
        $connection->close();

        $this->info('RabbitMQ topology declared successfully.');
    }
}
