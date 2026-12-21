<?php
require_once '../config/database.php'; // Подключение к БД
require_once '../data/converter.php';
// Обрабатываем AJAX‑запрос на изменение названия подразделения
if (isset($_POST['action']) && $_POST['action'] === 'changeName') {
  $unitId = intval($_POST['unitId']);
  $newName = trim($_POST['newName']);

  // Проверяем корректность данных
  if ($unitId > 0 && !empty($newName)) {
    try {
      // Подготавливаем SQL‑запрос с параметризацией
      $stmt = $pdo->prepare('UPDATE `structure` SET `name` = ? WHERE `id` = ?');
      $result = $stmt->execute([$newName, $unitId]);

      if ($result) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Название успешно изменено']);
        exit;
      } else {
        header('Content-Type: application/json', true, 500);
        echo json_encode(['success' => false, 'message' => 'Ошибка при выполнении запроса']);
        exit;
      }
    } catch (PDOException $e) {
      header('Content-Type: application/json', true, 500);
      echo json_encode(['success' => false, 'message' => 'Ошибка базы данных: ' . $e->getMessage()]);
      exit;
    }
  } else {
    header('Content-Type: application/json', true, 400);
    echo json_encode(['success' => false, 'message' => 'Некорректные данные']);
    exit;
  }
}
// Обрабатываем AJAX‑запрос на добавление подразделения
if (isset($_POST['action']) && $_POST['action'] === 'addUnit') {
  $parentId = intval($_POST['parentId']);
  $unitName = trim($_POST['unitName']);
  $shortName = trim($_POST['shortName'] ?? '');

  if ($parentId > 0 && !empty($unitName)) {
    try {
      $stmt = $pdo->prepare('INSERT INTO `structure` (`name`, `parent_id`, `shortname`) VALUES (?, ?, ?)');
      $result = $stmt->execute([$unitName, $parentId, $shortName]);

      if ($result) {
        $newId = $pdo->lastInsertId();
        header('Content-Type: application/json');
        echo json_encode([
          'success' => true,
          'message' => 'Подразделение успешно добавлено',
          'newId' => $newId
        ]);
        exit;
      } else {
        header('Content-Type: application/json', true, 500);
        echo json_encode(['success' => false, 'message' => 'Ошибка при выполнении запроса']);
        exit;
      }
    } catch (PDOException $e) {
      header('Content-Type: application/json', true, 500);
      echo json_encode(['success' => false, 'message' => 'Ошибка базы данных: ' . $e->getMessage()]);
      exit;
    }
  } else {
    header('Content-Type: application/json', true, 400);
    echo json_encode(['success' => false, 'message' => 'Некорректные данные']);
    exit;
  }
}

// Обрабатываем AJAX‑запрос на изменение родителя узла
if (isset($_POST['childrenId']) && isset($_POST['newParentId'])) {
    // Получаем ID дочернего узла и нового родителя
    $childrenId = intval($_POST['childrenId']);
    $newParentId = intval($_POST['newParentId']);

    // Проверяем, что ID корректны (положительные целые числа)
    if ($childrenId > 0 && $newParentId > 0) {
        try {
            // Подготавливаем SQL‑запрос с параметризацией для защиты от SQL‑инъекций
            $stmt = $pdo->prepare('UPDATE `structure` SET `parent_id` = ? WHERE `id` = ?');
            $result = $stmt->execute([$newParentId, $childrenId]);

            // Проверяем успешность выполнения запроса
            if ($result) {
                // Возвращаем успешный ответ в формате JSON
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Родитель успешно изменён']);
                exit;
            } else {
                // В случае ошибки выполнения запроса
                header('Content-Type: application/json', true, 500);
                echo json_encode(['success' => false, 'message' => 'Ошибка при выполнении запроса']);
                exit;
            }
        } catch (PDOException $e) {
            // Обработка исключений PDO
            header('Content-Type: application/json', true, 500);
            echo json_encode(['success' => false, 'message' => 'Ошибка базы данных: ' . $e->getMessage()]);
            exit;
        }
    } else {
        // Если ID некорректны
        header('Content-Type: application/json', true, 400);
        echo json_encode(['success' => false, 'message' => 'Некорректные ID']);
        exit;
    }
}

// Получаем ID выбранного подразделения (из GET‑параметра)
$departmentId = $_GET['department'] ?? '1'; // По умолчанию — ID 1

// Выполняем SQL‑запрос — ТОЛЬКО parent_id = 1 (фиксированное условие)
$stmt = $pdo->prepare('SELECT * FROM structure WHERE parent_id = 1 ORDER BY name');
$stmt->execute();
$units = $stmt->fetchAll(PDO::FETCH_ASSOC);
// echo "<pre>";
// echo "Текущий каталог: " . getcwd() . "\n";
// echo "Пытаемся загрузить: ../data/" . $departmentId . ".json\n";
// echo "Существование директории ../data/: " . (is_dir('../data/') ? 'ДА' : 'НЕТ') . "\n";
// echo "Права на запись в ../data/: " . (is_writable('../data/') ? 'ДА' : 'НЕТ') . "\n";
// echo "</pre>";
// Загружаем JSON‑данные для выбранного подразделения
$jsonFile = "../data/" . $departmentId . ".json";
$content = @file_get_contents($jsonFile);

if ($content === false) {
    // Файл не найден — генерируем данные через прямой вызов converter.php
    // echo "Файл $jsonFile не найден. Запускаем генерацию...<br>";

    // Сохраняем текущее значение $_GET для восстановления после вызова
    $originalGet = $_GET;
    $_GET['department'] = $departmentId;

    // Буферизация вывода, чтобы не выводить результат convert.php в текущий скрипт
    ob_start();
    include '../data/converter.php'; // Прямой вызов скрипта
    $output = ob_get_clean();

    // Восстанавливаем исходное состояние $_GET
    $_GET = $originalGet;

    // Проверяем, был ли создан файл
    if (file_exists($jsonFile)) {
        // echo "Файл успешно создан. Загружаем данные...<br>";
        $content = file_get_contents($jsonFile);
        $mockData = json_decode($content, true);
    } else {
        // echo "Ошибка: файл не был создан.<br>";
        $mockData = [];
    }
} else {
    $mockData = json_decode($content, true);
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="Cache-Control" content="no-cache" />
  <meta http-equiv="Cache-Control" content="max-age=6, must-revalidate" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Редактор подразделений</title>

  <script src="../js/g6.min.js"></script>

  <link rel="shortcut icon" href="/images/favicon.ico" type="image/x-icon">
  <link rel="stylesheet" href="../css/bootstrap.min.css" />
  <style type="text/css">
   body { margin: 0; }
   #container, #unitarea { position: absolute; } 
   #unitarea { overflow: auto; padding: 10px; background: #afeeee; }
   #container { overflow: hidden; padding: 10px; }
   #header {
    height: 100px;  Высота слоя 
    background: #FFFFFF; border-bottom: 2px solid #7B5427;
}
#header h1 { padding: 20px; margin: 0; }
#container { 
    width:100%; 
    top: 100px; /* Расстояние от верхнего края */ 
    bottom: 0; /* Расстояние снизу  */
}
.g6-component-tooltip {
    background-color: #fff;
    padding: 10px;
    box-shadow: rgb(174, 174, 174) 0px 0px 10px;
    font-size: 20px;
    width: fit-content;
    color: #000;
    border-radius: 4px;
}
.g6-minimap {
 position: absolute;
 top: 0px; /* Расстояние от верхнего края */ 
 right: 5px;
}
.g6-minimap-container {
    border: 1px solid #e2e2e2;
}
.g6-minimap-viewport {
    border: 2px solid rgb(25, 128, 255);
}
#contextMenu {
    position: absolute;
    list-style-type: none;
    padding: 10px 8px;
    left: -150px;
    background-color: rgba(255, 255, 255, 0.9);
    border: 1px solid #e2e2e2;
    border-radius: 4px;
    font-size: 12px;
    color: #545454;
}
#contextMenu li {
    cursor: pointer;
    list-style-type:none;
    list-style: none;
    margin-left: 0px;
}
#contextMenu li:hover {
    color: #aaa;
}
.g6-toolbar-ul {
    position: absolute;
    top: 10px;
    left: 10px;
    border: 1px solid #e2e2e2;
    border-radius: 4px;
    font-size: 12px;
    color: #545454;
    background-color: rgba(255, 255, 255, 0.9);
    padding: 10px 8px;
    box-shadow: rgb(174, 174, 174) 0px 0px 10px;
    width: 270px;
    cursor: pointer;
}
</style>
</head>
<body>

    <div id="header">
        <div class="input-group mb-3">
  <div class="input-group-prepend">
    <span class="input-group-text" id="inputGroup-sizing-default">Выберите подразделение</span>
  </div>
  <select class="form-control" id="unitSelect" aria-label="Выберите подразделение" aria-describedby="basic-addon2">
    <option value="">-- Выберите подразделение --</option>
    <?php foreach ($units as $unit): ?>
      <option value="<?= htmlspecialchars($unit['id']) ?>"
              <?= ($unit['id'] == $departmentId) ? 'selected' : '' ?>>
        <?= htmlspecialchars($unit['name']) ?>
      </option>
    <?php endforeach; ?>
  </select>
</div>



<div class="input-group mb-3" id="changeunit">
  <div class="input-group-prepend">
    <span class="input-group-text" id="inputGroup-sizing-default">Имя подразделения</span>
</div>
<input type="text" class="form-control" id="parentName" placeholder="Имя подразделения" aria-label="Имя подразделения" aria-describedby="basic-addon2">
<div class="input-group-prepend">
    <button class="btn btn-outline-secondary" type="button" onclick="changeName()">Изменить название</button>
</div>
<div class="input-group-prepend">
    <span class="input-group-text" id="inputGroup-sizing-default">ID подразделения</span>
    <input type="text" class="form-control" id="parentId" placeholder="ID подразделения" aria-label="ID подразделения" aria-describedby="basic-addon2" disabled="disabled">
</div>
<div class="input-group-prepend">
    <span class="input-group-text" id="inputGroup-sizing-default">Имя добавляемого подразделения</span>
</div>
<input type="text" class="form-control" id="newShortUnit" placeholder="Сокр..." aria-label="Имя добавляемого подразделения" aria-describedby="basic-addon2">
<input type="text" class="form-control" id="newUnit" placeholder="Имя добавляемого подразделения" aria-label="Имя добавляемого подразделения" aria-describedby="basic-addon2">
<div class="input-group-prepend">
    <button class="btn btn-outline-secondary" type="button" onclick="addUnit()">Добавить</button>
</div>
</div>

</div>

<div id="container">


</div>

<script>
    const container = document.getElementById('container');
    const descriptionDiv = document.createElement('div');
    descriptionDiv.innerHTML ='Переместите поддерево к новому родителю, перетащив корневой узел поддерева.';
    container.appendChild(descriptionDiv);
    const descriptionDiv2 = document.createElement('div');
    descriptionDiv2.innerHTML ='Одинарный клик выбор подразделения для редактирования. Двойной клик разворачивает узел.';
    container.appendChild(descriptionDiv2);
    // const data = <?php echo json_encode($mockData ?? []); ?>;
    const data = <?php echo json_encode($mockData ?? [], JSON_HEX_TAG); ?>;
    console.log(data);
    // const container = document.getElementById('container');
    const width = container.scrollWidth;
    const height = (container.scrollHeight || 500) - 20;
    ///Plugins
    const grid = new G6.Grid();
    const minimap = new G6.Minimap({
      size: [150, 100],
  });
    const graph = new G6.TreeGraph({
      container: 'container',
      width,
      height,
      modes: {
        default: [
          'drag-canvas',
          'zoom-canvas',
          {
            type: 'drag-node',
            enableDelegate: true,
        },
    ],
},
defaultNode: {
    size: [200, 50],
    type: 'rect',
    anchorPoints: [
      [0, 0.5],
      [1, 0.5],
  ],
  style: {
      fill: '#C6E5FF',
      stroke: '#5B8FF9',
  },

},
defaultEdge: {
    type: 'cubic-horizontal',
    style: {
      stroke: '#A3B1BF',
  },
},
nodeStateStyles: {
    closest: {
      fill: '#f00',
  },
},
layout: {
    type: 'compactBox',
    direction: 'LR',
    getId: function getId(d) {
      return d.id;
  },
  getHeight: function getHeight() {
      return 60;
  },
  getWidth: function getWidth() {
      return 200;
  },
  getVGap: function getVGap() {
      return 10;
  },
  getHGap: function getHGap() {
      return 80;
  },
},
plugins: [minimap, grid],

});

    
    console.log('GRAPH INFO', graph);
    console.log('graph.getZoom()', graph.getZoom())
    graph.node(function (node) {
          // let content;
      let content = node.name.replace(/(.{28})/g, '$1\n');



      return {

        linkPoints: {
          top: false,
      right: node.children && node.children.length > 0 ? true : false,//node.children? true:false,
      bottom: false,
      left: false,
      size: 20,
      lineWidth: 1,
      fill: '#72CC4A',
      stroke: 'black',
      name: 'collapse-icon',
  },

  label: content,
  labelCfg: {
          position: 'center',//node.children && node.children.length > 0 ? 'left' : 'center',
      },
  };

});
    graph.data(data);
    graph.render();
    graph.fitView();
    let minDisNode;
    graph.on('node:dragstart', (e) => {
      minDisNode = undefined;
      

  });
    graph.on('node:drag', (e) => {
      minDisNode = undefined;
      const item = e.item;
      const model = item.getModel();
      const nodes = graph.getNodes();
      let minDis = Infinity;
      nodes.forEach((inode) => {
        graph.setItemState(inode, 'closest', false);
        const node = inode.getModel();
        if (node.id === model.id) return;
        const dis = (node.x - e.x) * (node.x - e.x) + (node.y - e.y) * (node.y - e.y);
        if (dis < minDis) {
          minDis = dis;
          minDisNode = inode;
      }
  });
      console.log('minDis', minDis, minDisNode);
      if (minDis < 2000) graph.setItemState(minDisNode, 'closest', true);
      else minDisNode = undefined;
  });

    graph.on('node:dragend', (e) => {
      if (!minDisNode) {
        descriptionDiv.innerHTML = 'Не удалось. Нет узла рядом с перетаскиваемым узлом.';
        return;
    }
    const item = e.item;
    const id = item.getID();
    console.log('id',id);

    const data = graph.findDataById(id);
      // if the minDisNode is a descent of the dragged node, return
    let isDescent = false;
    const minDisNodeId = minDisNode.getID();
    G6.Util.traverseTree(data, (d) => {
        if (d.id === minDisNodeId) isDescent = true;
    });
    if (isDescent) {
        descriptionDiv.innerHTML = 'Не удалось. Целевой узел является потомком перетаскиваемого узла.';
        return;
    }

    graph.removeChild(id);
    setNewParent(id, minDisNodeId);



    setTimeout(() => {
        const newParentData = graph.findDataById(minDisNodeId);
        let newChildren = newParentData.children;
        if (newChildren) newChildren.push(data);
        else newChildren = [data];
        console.log('graph.getZoom()', graph.getZoom())
        graph.updateChildren(newChildren, minDisNodeId);
        descriptionDiv.innerHTML = 'Успешно.';
    //     graph.render();//
    // graph.fitView();//
    location.reload(); // Перезагружаем страницу для обновления данных
}, 600);
    setTimeout(() => {descriptionDiv.innerHTML ='Переместите поддерево к новому родителю, перетащив корневой узел поддерева.';}, 2000);

});

    function setNewParent(childrenId, newParentId) {
    console.log('childrenId', childrenId);
    console.log('newParentId', newParentId);

    fetch(window.location.href, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `childrenId=${childrenId}&newParentId=${newParentId}`
    })
    .then(response => response.json())
    .then(data => {
        console.log('data', data);
        if (data.success) {
            descriptionDiv.innerHTML = 'Успешно. Родитель изменён.';
        } else {
            descriptionDiv.innerHTML = 'Ошибка: ' + data.message;
        }
        selectNode();
    })
    .catch(error => {
        console.error('Error:', error);
        descriptionDiv.innerHTML = 'Ошибка сети или сервера.';
    });
}


    graph.on('node:click', (e) => {
      console.log('e', e)
      console.log(e.item._cfg.model.linkPoints.name);
      console.log('e.item._cfg.model.id', e.item._cfg.model.name);
      document.getElementById('parentId').value=e.item._cfg.model.id
      document.getElementById('parentName').value=e.item._cfg.model.name
      document.getElementById('newShortUnit').value=e.item._cfg.model.shortname;
  });
    graph.on('node:dblclick', (e) => {
      if (e.item._cfg.model.linkPoints.name === 'collapse-icon') {
        e.item.getModel().collapsed = !e.item.getModel().collapsed;
        graph.setItemState(e.item, 'collapsed', e.item.getModel().collapsed);
        graph.layout();
    }
});




    if (typeof window !== 'undefined')
      window.onresize = () => {
        if (!graph || graph.get('destroyed')) return;
        if (!container || !container.scrollWidth || !container.scrollHeight) return;
        graph.changeSize(container.scrollWidth, container.scrollHeight - 20);
    };
  // });fetch

document.getElementById('unitSelect').addEventListener('change', function() {
  const selectedUnitId = this.value;

  if (selectedUnitId) {
    // Перезагружаем страницу с новым параметром department
    const url = new URL(window.location.href);
    url.searchParams.set('department', selectedUnitId);
    window.location.href = url.toString();
  }
});

function changeName() {
  const parentId = document.getElementById('parentId').value;
  const newName = document.getElementById('parentName').value.trim();

  if (!parentId || !newName) {
    alert('Заполните ID и новое название подразделения');
    return;
  }

  fetch(window.location.href, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: `action=changeName&unitId=${encodeURIComponent(parentId)}&newName=${encodeURIComponent(newName)}`
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      alert('Название успешно изменено');
      // Обновляем данные на графике (опционально)
      updateNodeName(parentId, newName);
      location.reload(); // Перезагружаем страницу для обновления данных
    } else {
      alert('Ошибка: ' + data.message);
    }
  })
  .catch(error => {
    console.error('Error:', error);
    alert('Ошибка сети или сервера');
  });
}

function updateNodeName(nodeId, newName) {
  const node = graph.findById(nodeId);
  if (node) {
    node.update({ name: newName });
    graph.refresh();
  }
}
function addUnit() {
  const parentId = document.getElementById('parentId').value;
  const newUnitName = document.getElementById('newUnit').value.trim();
  const newShortName = document.getElementById('newShortUnit').value.trim();

  if (!parentId || !newUnitName) {
    alert('Заполните название подразделения и выберите родительское подразделение');
    return;
  }

  fetch(window.location.href, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: `action=addUnit&parentId=${encodeURIComponent(parentId)}&unitName=${encodeURIComponent(newUnitName)}&shortName=${encodeURIComponent(newShortName)}`
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      alert('Подразделение успешно добавлено');
      location.reload(); // Перезагружаем страницу для обновления данных
    } else {
      alert('Ошибка: ' + data.message);
    }
  })
  .catch(error => {
    console.error('Error:', error);
    alert('Ошибка сети или сервера');
  });
}

</script>


</body>
</html>