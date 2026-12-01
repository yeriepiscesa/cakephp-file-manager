<?php
declare(strict_types=1);

use Cake\Routing\RouteBuilder;

return static function (RouteBuilder $routes): void {
    $routes->scope('/admin/file-manager', ['plugin' => 'FileManager', 'prefix' => 'Admin'], function (
        RouteBuilder $builder,
    ): void {
        $id = ['id' => RouteBuilder::ID . '|' . RouteBuilder::UUID, 'pass' => ['id']];
        $builder->connect('/files/users-by-tenant', 'Files::usersByTenant');
        $builder->connect('/files/{id}', ['controller' => 'Files', 'action' => 'view', '_method' => 'GET'], $id);
        $builder->connect('/files/view/{id}', 'Files::view', $id);

        foreach (['/files' => 'Files', '/categories' => 'Categories', '/tags' => 'Tags'] as $path => $controller) {
            $builder->scope($path, ['controller' => $controller], function (RouteBuilder $files) use ($id): void {
                $files->connect('/', ['action' => 'index', '_method' => ['GET', 'HEAD']]);
                $files->post('/', ['action' => 'add']);
                $files->connect('/{id}', ['action' => 'edit', '_method' => ['PUT', 'PATCH']], $id);
                $files->connect('/{id}', ['action' => 'delete', '_method' => 'DELETE'], $id);

                $files->connect('/add', ['action' => 'add']);
                $files->connect('/edit/{id}', ['action' => 'edit'], $id);
                $files->connect('/delete/{id}', ['action' => 'delete'], $id);
            });
        }
    });
};
