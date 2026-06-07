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
        $channel->exchange_declare('ceres.events', AMQPExchangeType::TOPIC, false, true, false);

        // Declare failed/DLQ exchange
        $channel->exchange_declare('ceres.events.failed', AMQPExchangeType::TOPIC, false, true, false);

        // Declare main queue (durable)
        $channel->queue_declare('contest_service_queue', false, true, false, false);

        // Declare DLQ
        $channel->queue_declare('failed.contest_service_queue', false, true, false, false);

        // Bind main queue to main exchange with wildcard routing key
        $channel->queue_bind('contest_service_queue', 'ceres.events', 'contest.contest.image_updated');
        $channel->queue_bind('contest_service_queue', 'ceres.events', 'contest.contest.deleted');
        $channel->queue_bind('contest_service_queue', 'ceres.events', 'contest.material.deleted');

        $channel->queue_bind('contest_service_queue', 'ceres.events', 'payment.payment.succeeded');

        // Bind DLQ to failed exchange
        $channel->queue_bind('failed.contest_service_queue', 'ceres.events.failed', 'failed.contest_service_queue');

        $channel->close();
        $connection->close();

        $this->info('RabbitMQ topology declared successfully.');
    }
}
