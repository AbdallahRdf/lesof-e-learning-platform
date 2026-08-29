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
        $channel->queue_declare('course_service_queue', false, true, false, false);

        // Declare DLQ
        $channel->queue_declare('failed.course_service_queue', false, true, false, false);

        // Bind main queue to main exchange with wildcard routing key
        $channel->queue_bind('course_service_queue', 'lesof.events', 'course.test.passed');
        $channel->queue_bind('course_service_queue', 'lesof.events', 'course.lesson.completed');
        $channel->queue_bind('course_service_queue', 'lesof.events', 'payment.payment.succeeded');

        $channel->queue_bind('course_service_queue', 'lesof.events', 'course.course.image_updated');
        $channel->queue_bind('course_service_queue', 'lesof.events', 'course.course.deleted');
        $channel->queue_bind('course_service_queue', 'lesof.events', 'course.lesson.resource_updated');
        $channel->queue_bind('course_service_queue', 'lesof.events', 'course.lesson.deleted');
        $channel->queue_bind('course_service_queue', 'lesof.events', 'course.section.deleted');

        // Bind DLQ to failed exchange
        $channel->queue_bind('failed.course_service_queue', 'lesof.events.failed', 'failed.course_service_queue');

        $channel->close();
        $connection->close();

        $this->info('RabbitMQ topology declared successfully.');
    }
}
