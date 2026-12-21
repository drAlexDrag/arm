<?php
// Подключение вспомогательного файла для проверки авторизации
require_once '../auth.php';
require_once '../config/database.php'; // Подключение к БД
require_once '../data/converter.php';

// Получаем ID подразделения и номер для подсветки
$departmentId = isset($_GET['department']) ? (int)$_GET['department'] : 0;
$successorId = isset($_GET['successor_department_id']) ? (int)$_GET['successor_department_id'] : $departmentId;
$highlightPhone = isset($_GET['highlight']) ? trim($_GET['highlight']) : '';
// Получаем название подразделения абонента 
$userDepartment = [];
if ($successorId) {
    try {
        $stmt = $pdo->prepare("SELECT id, name FROM structure WHERE id = ?");
        $stmt->execute([$successorId]);
        $userDepartment = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Обработка ошибки
    }
}
// Функция для поиска корневого подразделения
function findRootDepartment($pdo, $departmentId) {
    $currentId = $departmentId;

    while (true) {
        $stmt = $pdo->prepare("SELECT id, parent_id FROM structure WHERE id = ?");
        $stmt->execute([$currentId]);
        $department = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$department) {
            break;
        }

        if ($department['parent_id'] == 1) {
            return $department['id']; // Нашли корневое подразделение
        }

        $currentId = $department['parent_id']; // Поднимаемся выше
    }

    return $departmentId; // Если не нашли parent_id = 1, возвращаем исходный ID
}

// Определяем корневой ID для отображения графа
$rootDepartmentId = $departmentId ? findRootDepartment($pdo, $departmentId) : 1;

// Получаем название подразделения
$currentDepartment = [];
if ($departmentId) {
    try {
        $stmt = $pdo->prepare("SELECT id, name FROM structure WHERE id = ?");
        $stmt->execute([$departmentId]);
        $currentDepartment = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Обработка ошибки
    }
}

// Получаем контакты подразделения
$contacts = [];
if ($successorId) {
    try {
        $sql = "
            SELECT
                c.ncatalog_name AS name,
                c.ncatalog_number AS phone,
                c.ncatalog_cabinet AS room_number,
                c.visibility AS visibility,
                c.authority AS authority
            FROM ncatalog c
            JOIN structure s ON c.structure_id = s.id
            WHERE c.structure_id = ? AND c.visibility = 1
            ORDER BY c.authority DESC, c.ncatalog_name ASC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$successorId]);
        $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        echo '<div style="background: #f8d7da; color: #721c24; padding: 15px; margin: 20px 0; border-radius: 4px;">';
        echo '<strong>Ошибка базы данных:</strong> ' . htmlspecialchars($e->getMessage()) . '<br>';
        echo 'SQL: ' . htmlspecialchars($sql);
        echo '</div>';
        $contacts = [];
    }
}

// Определяем имя файла JSON для загрузки графа
$filename = $rootDepartmentId;
$content = @file_get_contents("../data/" . $filename . ".json");

if ($content === false) {
    // Если файл не найден, используем пустой массив
    $mockData = [];
} else {
    $mockData = json_decode($content, true);
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Справочник абонентов: <?php echo htmlspecialchars($currentDepartment['name'] ?? 'Неизвестно'); ?></title>
    <script src="../js/g6.min.js"></script>
    <!-- Стили остаются без изменений -->
    <link rel="stylesheet" href="../css/department.css" />
</head>
<body>
    <header>
        <div class="header-content">
            <div class="logo">АРМ — Справочник телефонных абонентов предприятия</div>
            <nav>
                <div style="display: flex; align-items: center; gap: 15px; flex: 1;">
                    <form id="searchForm" style="display: flex; gap: 5px; flex: 1; max-width: 400px;">
                        <input
                            type="text"
                            id="phoneSearch"
                            placeholder="Поиск по номеру телефона..."
                            style="flex: 1; padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px;"
                >
                        <button
                            type="submit"
                            style="padding: 8px 16px; background: #2a5298; color: white; border: none; border-radius: 4px; cursor: pointer;"
                >
                    Найти
        </button>
    </form>

    <ul style="list-style: none; display: flex; gap: 15px; margin: 0; padding: 0;">
        <?php if (is_logged_in()): ?>
            <li><a href="../index.php">Справочник абонентов</a></li>
            <li><a href="../logs/admin_logs.php">Журнал действий</a></li>
            <li><a href="../contacts/contacts.php">Редактировать справочник абонентов</a></li>
            <?php if (is_admin()): ?>
                <li><a href="../admin/dashboard.php">Панель администратора</a></li>
            <?php endif; ?>
            <li><a href="../logout.php">Выйти</a></li>
        <?php else: ?>
            <li><a href="../index.php">Главная</a></li>
            <!-- <li><a href="../login.php" class="btn login-link">Войти в систему</a></li> -->
        <?php endif; ?>
    </ul>
</div>
</nav>
</div>
</header>
<h3><?php echo htmlspecialchars($currentDepartment['name'] ?? 'Неизвестно'); ?></h3>

<div class="container-fluid" id="container">
</div>

<!-- Модальное окно -->
<div id="contactsModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle"><?php echo htmlspecialchars($currentDepartment['name'] ?? 'Неизвестно'); ?>: <?php echo htmlspecialchars($userDepartment['name'] ?? 'Неизвестно'); ?></h3>
            <span class="close-btn">&times;</span>
        </div>
        <div class="modal-body">
            <p>Загрузка контактов...</p>
        </div>
    </div>
</div>

<footer>
    <p>АРМ — Справочник телефонных абонентов предприятия &copy; <?php echo date('Y'); ?></p>
</footer>
<script>
window.departmentData = {
    contacts: <?php echo json_encode($contacts, JSON_HEX_QUOT | JSON_HEX_TAG); ?>,
    highlightPhone: <?php echo json_encode($highlightPhone); ?>,
    departmentName: <?php echo json_encode($currentDepartment['name'] ?? 'Неизвестно'); ?>,
    rootDepartmentId: <?php echo json_encode($rootDepartmentId); ?>
};
console.log('Data passed from PHP:', window.departmentData);
</script>

<script>
console.log('Department data:', window.departmentData);
console.log('Highlight phone:', window.departmentData.highlightPhone);
console.log('Contacts count:', window.departmentData.contacts?.length);

const mockData = <?php echo json_encode($mockData ?? []); ?>;
const colors = {
    B: '#5B8FF9',
    R: '#F46649',
    Y: '#EEBC20',
    G: '#5BD8A6',
    DI: '#A7A7A7',
};

// Компонент props
const props = {
    data: mockData,
    config: {
        padding: [20, 50],
        defaultLevel: 3,
        defaultZoom: 0.9,
        modes: {
            default: ['zoom-canvas', 'drag-canvas'],
            custom: ['zoom-canvas', 'drag-canvas', 'drag-node']
        },
    },
    };

const container = document.getElementById('container');
container.style.width = '95%';
container.style.height = '700px';
const width = container.clientWidth;
const height = container.clientHeight;

const minimap = new G6.Minimap({
  size: [100, 75],
});

// Контекстное меню
const contextMenu = new G6.Menu({
  getContent(evt) {
    let header;
    if (evt.target && evt.target.isCanvas && evt.target.isCanvas()) {
      header = 'Canvas ContextMenu';
    } else if (evt.item) {
      const itemType = evt.item.getModel().name;
      header = `${itemType.toUpperCase()}`;
    }
    return `
    <h3>${header}</h3>`;
  },
  handleMenuClick: (target, item) => {
    console.log(target, item);
  },
  offsetX: 16 + 10,
  offsetY: 0,
  itemTypes: ['node', 'edge', 'canvas'],
});

// Настройки по умолчанию
const defaultConfig = {
  width,
  height,
  modes: {
    default: ['brush-select', 'zoom-canvas', 'drag-canvas'],
  },
  fitView: true,
  animate: true,
  defaultNode: {
    type: 'flow-rect',
  },
  nodeStateStyles: {
    active: {
      fill: 'red',
      fillOpacity: 0.8,
    },
    selected: {
      fill: 'black',
      lineWidth: 5,
    },
  },
  defaultEdge: {
    type: 'cubic-horizontal',
    style: {
      stroke: '#000000',
    },
  },
  layout: {
    type: 'compactBox',
    direction: 'LR',
    getId: function getId(d) {
      return d.id;
    },
    getHeight: function getHeight() {
      return 30;
    },
    getWidth: function getWidth() {
      return 200;
    },
    getVGap: function getVGap() {
      return 20;
    },
    getHGap: function getHGap() {
      return 120;
    },
  },
// layout: {
//     type: 'compactBox',
//     direction: 'LR',
//     getId: (d) => d.id,
//     getHeight: () => 60, // Увеличили высоту для лучшей читаемости
//     getWidth: () => 262, // Соответствует ширине узла
//     getVGap: () => 40, // Вертикальный отступ
//     getHGap: () => 150, // Горизонтальный отступ
//     // Ключевое: учитываем состояние collapsed при расчёте детей
//     getChildren: (node) => {
//       if (node.collapsed) {
//         return []; // Если узел свёрнут, не показываем детей
//       }
//       return node.children || [];
//     },
//   },


};

// Регистрация пользовательских узлов и рёбер
const registerFn = () => {
  G6.registerNode(
  'flow-rect',
  {
    shapeType: 'flow-rect',
    draw(cfg, group) {
      const {
        name = '',
        shortname = '',
        parent_id, // Получаем parent_id из данных узла
      } = cfg;
      const grey = '#000000';

      const rectConfig = {
        width: 262,
        height: 60,
        lineWidth: 1,
        fontSize: 12,
        fill: '#C6E5FF',
        radius: 4,
        stroke: grey,
        opacity: 1,
        name: 'name-rect'
      };

      const nodeOrigin = {
        x: -rectConfig.width / 2,
        y: -rectConfig.height / 2,
      };

      // Если узел корневой (parent_id = 1), рисуем специальный фон
      if (parent_id === 1) {
        group.addShape('rect', {
          attrs: {
            x: nodeOrigin.x,
            y: nodeOrigin.y,
            width: rectConfig.width,
            height: rectConfig.height,
            fill: '#f0f0f0', // Светло‑серый фон для корневого узла
            stroke: '#ccc',
            cursor: 'not-allowed', // Курсор «запрет» для корневого узла
            opacity: 0.8
          }
        });
      }

      // Основной прямоугольник (для некорневых узлов или поверх спецфона для корневого)
      const rect = group.addShape('rect', {
        attrs: {
          x: nodeOrigin.x,
          y: nodeOrigin.y,
          ...rectConfig,
        },
      });

      // Заголовок
      group.addShape('text', {
        attrs: {
          textAlign: 'left',
          textBaseline: 'bottom',
          x: 12 + nodeOrigin.x,
          y: 40 + nodeOrigin.y,
          text: name.length > 28 ? name.substr(0, 28) + '...' : name,
          fontSize: 16,
          opacity: 1,
          fill: 'black',
          cursor: parent_id === 1 ? 'not-allowed' : 'pointer', // Меняем курсор в зависимости от типа узла
        },
        name: 'name-shape',
      });

      // Короткое имя
      group.addShape('text', {
        attrs: {
          textAlign: 'left',
          textBaseline: 'bottom',
          x: 5 + nodeOrigin.x,
          y: rect.getBBox().maxY - 42,
          text: shortname,
          fontSize: 16,
          fill: '#000000',
          opacity: 0.85,
        },
      });

      // Кнопка сворачивания/разворачивания (показываем только для некорневых узлов)
      if (cfg.children && cfg.children.length && parent_id !== 1) {
        group.addShape('rect', {
          attrs: {
            x: rectConfig.width / 2 - 8,
            y: -8,
            width: 16,
            height: 16,
            stroke: 'black',
            cursor: 'pointer',
            fill: '#fff',
          },
          name: 'collapse-back',
          modelId: cfg.id,
        });

        group.addShape('text', {
          attrs: {
            x: rectConfig.width / 2,
            y: 1,
            textAlign: 'center',
            textBaseline: 'middle',
            text: cfg.collapsed ? '+' : '-',
            fontSize: 16,
            cursor: 'pointer',
            fill: '#000000',
          },
          name: 'collapse-text',
          modelId: cfg.id,
        });
      }

      return rect;
    },
    update(cfg, item) {
      // Здесь можно добавить логику обновления узла при изменении данных
    },
    setState(name, value, item) {
      if (name === 'collapse') {
        const group = item.getContainer();
        const collapseText = group.find((e) => e.get('name') === 'collapse-text');
        if (collapseText) {
          collapseText.attr({
            text: value ? '+' : '-',
          });
        }
      }
    },
    getAnchorPoints() {
      return [
        [0, 0.5],
        [1, 0.5],
      ];
    },
  },
  'rect',
);


  G6.registerEdge(
    'flow-cubic',
    {
      getControlPoints(cfg) {
        let controlPoints = cfg.controlPoints;
        if (!controlPoints || !controlPoints.length) {
          const { startPoint, endPoint, sourceNode, targetNode } = cfg;
          const { x: startX, y: startY } = sourceNode ? sourceNode.getModel() : startPoint;
          const { x: endX, y: endY } = targetNode ? targetNode.getModel() : endPoint;

          let curveStart = (endX - startX) * 0.3;
          let curveEnd = (endY - startY) * 0.3;

          curveStart = curveStart > 40 ? 40 : curveStart;
          curveEnd = curveEnd < -30 ? curveEnd : -30;

          controlPoints = [
            { x: startPoint.x + curveStart, y: startPoint.y },
            { x: endPoint.x + curveEnd, y: endPoint.y },
          ];
        }
        return controlPoints;
      },
      getPath(points) {
        const path = [];
        path.push(['M', points[0].x, points[0].y]);
        path.push([
          'C',
          points[1].x,
          points[1].y,
          points[2].x,
          points[2].y,
          points[3].x,
          points[3].y,
        ]);
        return path;
      },
    },
    'single-line',
  );
};

registerFn();

let graph = null;

const initGraph = (data) => {
  if (!data) {
    return;
  }
  // Если граф уже существует, обновляем данные
  if (graph) {
    graph.changeData(data);
    graph.layout();
    setTimeout(() => graph.refresh(), 200);
    return;
  }

  const tooltip = new G6.Tooltip({
    offsetX: 20,
    offsetY: 30,
    itemTypes: ['node'],
    getContent: (e) => {
      const outDiv = document.createElement('div');
      const nodeName = e.item.getModel().name;
      let formattedNodeName = '';
      for (let i = 0; i < nodeName.length; i++) {
        formattedNodeName = `${formattedNodeName}${nodeName[i]}`;
        if (i !== 0 && i % 51 === 0) formattedNodeName = `${formattedNodeName}<br/>`;
      }
      outDiv.innerHTML = `${formattedNodeName}`;
      return outDiv;
    },
    shouldBegin: (e) => {
      if (e.target.get('name') === 'name-shape') return true;
      return false;
    },
  });

  graph = new G6.TreeGraph({
    container: 'container',
    ...defaultConfig,
    // plugins: [tooltip, minimap, contextMenu],
    plugins: [tooltip, contextMenu],
  });

  graph.data(data);
  graph.render();
  graph.fitView([20, 10, 20, 15]);

console.log (graph.cfg.data);
// const handleCollapse = (e) => {
//   e.stopPropagation(); // Останавливаем распространение события

//   const target = e.target;
//   const id = target.get('modelId');
//   const item = graph.findById(id);
//   const nodeModel = item.getModel();

//   // Сохраняем предыдущее состояние
//   const wasCollapsed = nodeModel.collapsed;
//   nodeModel.collapsed = !wasCollapsed;

//   console.log(wasCollapsed ? 'Разворачиваю нод: ' + id : 'Сворачиваю нод: ' + id);

//   // Обновляем состояние узла
//   graph.setItemState(item, 'collapse', nodeModel.collapsed);

//   // Перестраиваем макет графа
//   graph.layout();
//   refreshGraph();

//   // Принудительно перерисовываем граф
//   // setTimeout(() => {
//   //   graph.refresh();
//   // }, 100);
// };


// // Обработчики для элементов управления сворачиванием
// graph.on('collapse-text:click', handleCollapse);
// graph.on('collapse-back:click', handleCollapse);




  // Обработчик клика по узлу — открытие модального окна с контактами



graph.on('node:click', async (ev) => {
  const target = ev.target;
  const nodeModel = ev.item.getModel();
  const childrenId = nodeModel.id;
  const parentId = nodeModel.parent_id;

  // Проверяем, является ли узел корневым (parent_id = 1)
  if (parentId === 1) {
    console.log('Клик по корневому узлу (parent_id = 1) — игнорируем');
    return;
  }

  // Получаем имя элемента, по которому кликнули
  const shapeName = target.get('name');

  // Игнорируем клики по элементам управления сворачиванием
  if (shapeName === 'collapse-back' || shapeName === 'collapse-text') {
    console.log('Игнорируем клик по элементу управления сворачиванием');
    return;
  }

  const nodeName = nodeModel.name;
  const modalBody = document.querySelector('.modal-body');

  // Показываем индикатор загрузки в модальном окне
  modalBody.innerHTML = '<p class="loading">Загрузка контактов...</p>';
  openModal(); // Открываем модальное окно

  console.log('Выбран нод: ', childrenId);

  try {
    const response = await fetch('get_contacts.php?department_id=' + childrenId);
    if (!response.ok) {
      throw new Error('Ошибка сети или сервера');
    }
    const contacts = await response.json();

    // Обновляем заголовок модального окна с именем подразделения
    document.getElementById('modalTitle').textContent =
      'Контакты подразделения: ' + (nodeName || 'Неизвестно');

    // Отображаем контакты в теле модального окна
    displayContacts(contacts);
  } catch (error) {
    console.error('Ошибка при загрузке контактов:', error);
    modalBody.innerHTML =
      '<p class="error">Не удалось загрузить контакты. Проверьте подключение к серверу.</p>';
  }
});



};

initGraph(mockData);

// Автоматическое открытие модального окна, если есть номер для подсветки
document.addEventListener('DOMContentLoaded', function() {
  setTimeout(() => {
    if (window.departmentData?.highlightPhone) {
      console.log('Попытка автооткрытия для номера:', window.departmentData.highlightPhone);

      // Ждём завершения отрисовки графа (если используется G6)
      if (typeof graph !== 'undefined' && graph) {
        // Открываем окно
        if (openModal()) {
          // Загружаем и отображаем контакты
          displayContacts(window.departmentData.contacts, window.departmentData.highlightPhone);
        }
      } else {
        console.warn('Граф G6 ещё не инициализирован');
      }
    }
  }, 300); // Задержка 300 мс для завершения отрисовки
});
function refreshGraph() {
  if (!graph) return;

  try {
    // Пересчитываем макет
    graph.layout();

    // Принудительная перерисовка
    setTimeout(() => {
      graph.refreshPositions();
      graph.refresh();
    }, 150);

    console.log('Граф успешно обновлён после сворачивания/разворачивания');
  } catch (error) {
    console.error('Ошибка при обновлении графа:', error);
  }
}

// Функция поиска узла по ID
function findNodeById(nodeId) {
  if (!graph) return null;
  const nodes = graph.getNodes();
  return nodes.find(node => node.getModel().id === nodeId);
}

// Функция открытия модального окна
function openModal() {
  const modal = document.getElementById('contactsModal');
  if (!modal) {
    console.error('Модальное окно не найдено!');
    return false;
  }

  // Принудительно устанавливаем display: block
  modal.style.display = 'block';

  // Добавляем класс для дополнительных стилей
  modal.classList.add('show');

  document.body.style.overflow = 'hidden';
  return true;
}

function closeModal() {
  const modal = document.getElementById('contactsModal');
  if (modal) {
    modal.classList.remove('show');
    document.body.style.overflow = 'auto'; // Восстанавливаем скролл
  }
}

// Закрытие по крестику
document.querySelector('.close-btn')?.addEventListener('click', function() {
  const modal = document.getElementById('contactsModal');
  if (modal) {
    modal.style.display = 'none';
    modal.classList.remove('show');
    document.body.style.overflow = 'auto';
  }
});

// Закрытие при клике вне окна
window.addEventListener('click', function(event) {
  const modal = document.getElementById('contactsModal');
  if (event.target === modal) {
    modal.style.display = 'none';
    modal.classList.remove('show');
    document.body.style.overflow = 'auto';
  }
});

function displayContacts(contacts, highlightPhone = window.departmentData.highlightPhone, departmentName = null) {
  const modalBody = document.querySelector('.modal-body');
  const modalTitle = document.getElementById('modalTitle');

  // Обновляем заголовок, если передано имя подразделения
  if (departmentName) {
    modalTitle.textContent = 'Контакты подразделения: ' + departmentName;
  }

  if (contacts.length === 0) {
    modalBody.innerHTML = '<p>В этом подразделении нет доступных контактов</p>';
    return;
  }

  let html = `
    <table class="contacts-table">
      <thead>
        <tr>
          <th>ФИО</th>
          <th>Номер телефона</th>
          <th>Кабинет</th>
        </tr>
      </thead>
      <tbody>
  `;

  contacts.forEach(contact => {
    // Проверяем, нужно ли подсвечивать эту строку
    const shouldHighlight = highlightPhone &&
      contact.phone &&
      contact.phone.includes(highlightPhone);

    html += `
      <tr${shouldHighlight ? ' class="highlighted-row"' : ''}>
        <td>${htmlEscape(contact.name || '—')}</td>
        <td><strong>${htmlEscape(contact.phone || '—')}</strong></td>
        <td>${htmlEscape(contact.room_number || '—')}</td>
      </tr>
    `;
  });

  html += '</tbody></table>';
  modalBody.innerHTML = html;

  // Если есть номер для подсветки, прокручиваем к нему
  if (highlightPhone) {
    const highlightedRow = modalBody.querySelector('.highlighted-row');
    if (highlightedRow) {
      highlightedRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  }
}


function htmlEscape(str) {
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

// Обработчик формы поиска
// Обработчик формы поиска
document.getElementById('searchForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  const searchQuery = document.getElementById('phoneSearch').value.trim();

  if (!searchQuery) return;

  try {
    const response = await fetch('../catalog/search_handler.php?phone=' + encodeURIComponent(searchQuery));
    const data = await response.json();

    if (data.success && data.root_department_id) {
      // Перезагружаем страницу с корневым подразделением
      window.location.href = '../catalog/department.php?department=' +
        data.root_department_id +
        '&successor_department_id=' + data.department_id +
        '&highlight=' + encodeURIComponent(searchQuery);
    } else if (data.success && data.department_id && data.department_name) {
      // Если корневое не найдено, показываем текущее подразделение
      window.location.href = '../catalog/department.php?department=' +
        data.department_id +
        '&highlight=' + encodeURIComponent(searchQuery);

      // Открываем модальное окно и передаём имя подразделения
      openModal();
      displayContacts(window.departmentData.contacts, searchQuery, data.department_name);
    } else {
      alert(data.message || 'Абонент не найден');
    }
  } catch (error) {
    console.error('Ошибка при поиске:', error);
    alert('Произошла ошибка при поиске абонента');
  }
});

// Обработчик изменения размера окна
if (typeof window !== 'undefined') {
  window.onresize = () => {
    if (!graph || graph.get('destroyed')) return;
    if (!container || !container.scrollWidth || !container.scrollHeight) return;

    // Обновляем размер графа при изменении размера окна
    graph.changeSize(container.clientWidth, container.clientHeight);
  };
}

// Функция для подсветки узла на графе
function highlightNode(phoneNumber) {
  if (!graph) return;

  // Ищем узел, содержащий контакт с указанным телефоном
  const nodes = graph.getNodes();
  let targetNode = null;

  for (const node of nodes) {
    const nodeModel = node.getModel();
    // Предполагаем, что в данных узла есть информация о контактах
    if (nodeModel.contacts) {
      const hasContact = nodeModel.contacts.some(contact =>
        contact.phone && contact.phone.includes(phoneNumber)
      );
      if (hasContact) {
        targetNode = node;
        break;
      }
    }
  }

  if (targetNode) {
    // Снимаем подсветку со всех узлов
    graph.getNodes().forEach(n => {
      graph.setItemState(n, 'highlighted', false);
    });

    // Подсвечиваем найденный узел
    graph.setItemState(targetNode, 'highlighted', true);

    // Прокручиваем к узлу
    graph.focusItem(targetNode, true, {
      animation: {
        duration: 500,
        easing: 'easeCubic',
      },
    });
  }
}

// Добавляем стили для подсвеченного узла
if (graph) {
  graph.node(node => {
    return {
      style: {
        highlighted: {
          fill: '#FFD700', // Золотой цвет для подсветки
          stroke: '#FFA500',
          lineWidth: 3,
        },
      },
    };
  });
}

// Автоподсветка при загрузке, если указан номер для подсветки
document.addEventListener('DOMContentLoaded', function() {
  setTimeout(() => {
    if (window.departmentData?.highlightPhone) {
      highlightNode(window.departmentData.highlightPhone);
    }
  }, 500);
});

// Функция для поиска подразделения по номеру телефона
async function searchDepartmentByPhone(phoneNumber) {
  try {
    const response = await fetch('../catalog/search_handler.php?phone=' + encodeURIComponent(phoneNumber));
    if (!response.ok) throw new Error('Network error');

    const data = await response.json();

    if (data.success && data.department_id) {
      return {
        departmentId: data.department_id,
        rootDepartmentId: data.root_department_id || data.department_id,
      };
    }
    return null;
  } catch (error) {
    console.error('Ошибка поиска подразделения:', error);
    return null;
  }
}

// Инициализация при полной загрузке страницы
document.addEventListener('DOMContentLoaded', () => {
  console.log('Страница загружена, граф инициализирован');

  // Если есть номер для подсветки, выполняем автоподсветку
  if (window.departmentData?.highlightPhone) {
    setTimeout(() => {
      highlightNode(window.departmentData.highlightPhone);
    }, 800);
  }
});
</script>
</body>
</html>
