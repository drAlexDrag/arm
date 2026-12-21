<?php
session_start();
require_once '../auth.php';
require_once '../config/database.php';



require_admin();


try {
    $stmt = $pdo->prepare("
        SELECT s.*, p.name AS parent_name
        FROM structure s
        LEFT JOIN structure p ON s.parent_id = p.id
        ORDER BY s.id
    ");
    $stmt->execute();
    $structure = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Ошибка при получении данных: " . $e->getMessage());
}

// Преобразуем данные для G6 в древовидную структуру
function buildTree($items, $parentId = null) {
    $tree = [];
    foreach ($items as $item) {
        if ($item['parent_id'] == $parentId) {
            $children = buildTree($items, $item['id']);
            if (!empty($children)) {
                $item['children'] = $children;
            }
            $tree[] = [
                'id' => (string)$item['id'],
                'name' => htmlspecialchars($item['name']),
                'shortname' => htmlspecialchars($item['shortname'] ?? ''),
                'collapsed' => (bool)$item['collapsed'],
                'visibility' => (bool)$item['visibility'],
                'status' => $item['visibility'] ? 'G' : 'R', // G — видимое, R — скрытое
                'rate' => $item['collapsed'] ? 0.3 : 0.8, // прогресс-бар
                'variableName' => $item['shortname'] ?: 'Без сокращения',
                'variableValue' => $item['visibility'] ? 0.75 : 0.25,
                'variableUp' => !$item['collapsed'],
                'label' => $item['name'],
                'currency' => 'руб.'
            ];
        }
    }
    return $tree;
}

$treeData = buildTree($structure);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Визуализация структуры организации</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background-color: #f5f5f5; color: #333; line-height: 1.6; }
        .container { max-width: 1200px; margin: 40px auto; padding: 20px; }
        header { background: linear-gradient(135deg, #1e3c72, #2a5298); color: white; padding: 15px 0; margin-bottom: 30px; }
        .header-content { display: flex; justify-content: space-between; align-items: center; max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .logo { font-size: 1.5em; font-weight: bold; }
        nav ul { list-style: none; display: flex; gap: 15px; }
        nav a { color: white; text-decoration: none; padding: 5px 10px; border-radius: 4px; transition: background 0.3s; }
        nav a:hover { background: rgba(255, 255, 255, 0.2); }
        h1 { color: #2a5298; margin-bottom: 20px; text-align: center; }
        .controls { background: white; padding: 15px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .btn { display: inline-block; padding: 10px 20px; background: #2a5298; color: white; text-decoration: none; border-radius: 4px; font-weight: bold; transition: background 0.3s; margin-right: 10px; }
        .btn:hover { background: #1e3c72; }
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #218837; }
        #org-chart { width: 100%; height: 600px; border: 1px solid #ddd; border-radius: 8px; background: white; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        footer { text-align: center; padding: 20px 0; color: #666; font-size: 0.9em; margin-top: 30px; border-top: 1px solid #ddd; }
    </style>
</head>
<body>
    <header>
        <div class="header-content">
            <div class="logo">Панель администратора</div>
            <nav>
                <ul>
                    <li><a href="../index.php">Главная</a></li>
            <li><a href="users_list.php">Управление пользователями</a></li>
            <li><a href="structure_view.php" class="btn-structure">Структура организации</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <h1>Визуализация организационной структуры</h1>

        <div class="controls">
            <a href="structure_edit.php" class="btn btn-success">Добавить подразделение</a>
            <button onclick="refreshChart()" class="btn">Обновить график</button>
        </div>

        <div id="org-chart"></div>
    </div>

    <footer>
        <p>Система управления организационной структурой &copy; <?php echo date('Y'); ?></p>
    </footer>

    <script type="module">
        import { Rect as GRect, Text as GText } from 'https://unpkg.com/@antv/g@latest/dist/g.esm.js';
        import {
          Badge,
          CommonEvent,
          ExtensionCategory,
          Graph,
          GraphEvent,
          iconfont,
          Label,
          Rect,
          register,
          treeToGraphData,
        } from 'https://unpkg.com/@antv/g6@latest/dist/g6.esm.js';

        const style = document.createElement('style');
        style.innerHTML = `@import url('${iconfont.css}');`;
        document.head.appendChild(style);

        const COLORS = {
          B: '#1783FF',
          R: '#F46649',
          Y: '#DB9D0D',
          G: '#60C42D',
          DI: '#A7A7A7',
        };
        const GREY_COLOR = '#CED4D9';

        class TreeNode extends Rect {
          get data() {
            return this.context.model.getNodeLikeDatum(this.id);
          }

          get childrenData() {
            return this.context.model.getChildrenData(this.id);
          }

          getLabelStyle(attributes) {
            const [width, height] = this.getSize(attributes);
            return {
              x: -width / 2 + 8,
              y: -height / 2 + 16,
              text: this.data.name,
              fontSize: 12,
              opacity: 0.85,
              fill: '#000',
              cursor: 'pointer',
            };
          }

          drawLabelShape(attributes, container) {
            const labelStyle = this.getLabelStyle(attributes);
            this.upsert('label', GText, labelStyle, container);
          }

          getPriceStyle(attributes) {
            const [width, height] = this.getSize(attributes);
            return {
              x: -width / 2 + 8,
              y: height / 2 - 8,
              text: this.data.label,
              fontSize: 16,
              fill: '#000',
              opacity: 0.85,
            };
          }

          drawPriceShape(attributes, container) {
            const priceStyle = this.getPriceStyle(attributes);
            this.upsert('price', GText, priceStyle, container);
          }

          getCurrencyStyle(attributes) {
            const [, height] = this.getSize(attributes);
            return {
              x: this.shapeMap['price'].getLocalBounds().max[0] + 4,
              y: height / 2 - 8,
              text: this.data.currency,
              fontSize: 12,
              fill: '#000',
              opacity: 0.75,
            };
          }

          drawCurrencyShape(attributes, container) {
            const currencyStyle = this.getCurrencyStyle(attributes);
            this.upsert('currency', GText, currencyStyle, container);
          }

          getPercentStyle(attributes) {
            const [width, height] = this.getSize(attributes);
            return {
              x: width / 2 - 4,
              y: height / 2 - 8,
              text: `${((Number(this.data.variableValue) || 0) * 100).toFixed(2)}%`,
              fontSize: 12,
              textAlign: 'right',
              fill: COLORS[this.data.status],
            };
          }

          drawPercentShape(attributes, container) {
            const percentStyle = this.getPercentStyle(attributes);
            this.upsert('percent', GText, percentStyle, container);
          }

          getTriangleStyle(attributes) {
            const percentMinX = this.shapeMap['percent'].getLocalBounds().min[0];
            const [, height] = this.getSize(attributes);
            return {
              fill: COLORS[this.data.status],
              x: this.data.variableUp ? percentMinX - 18 : percentMinX,
              y: height / 2 - 16,
              fontFamily: 'iconfont',
              fontSize: 16,
              text: '\ue62d',
              transform: this.data.variableUp ? [] : [['rotate', 180]],
            };
          }

          drawTriangleShape(attributes, container) {
            const triangleStyle = this.getTriangleStyle(attributes);
            this.upsert('triangle', Label, triangleStyle, container);
          }

          getVariableStyle(attributes) {
            const [, height] = this.getSize(attributes);
            return {
              fill: '#000',
              fontSize: 12,
              opacity: 0.45,
              text: this.data.variableName,
              textAlign: 'right',
              x: this.shapeMap['triangle'].getLocalBounds().min[0] - 4,
              y: height / 2 - 8,
            };
          }

          drawVariableShape(attributes, container) {
            const variableStyle = this.getVariableStyle(attributes);
            this.upsert('variable', GText, variableStyle, container);
          }

          getCollapseStyle(attributes) {
            if (this.childrenData.length === 0) return false;
            const { collapsed } = attributes;
            const [width, height] = this.getSize(attributes);
            return {
              backgroundFill: '#fff',
              backgroundHeight: 16,
              backgroundLineWidth: 1,
              backgroundRadius: 0,
              backgroundStroke: GREY_COLOR,
              backgroundWidth: 16,
              cursor: 'pointer',
              fill: GREY_COLOR,
              fontSize: 16,
              text: collapsed ? '+' : '-',
              textAlign: 'center',
              textBaseline: 'middle',
              x: width / 2,
              y: 0,
            };
          }

          drawCollapseShape(attributes, container) {
            const collapseStyle = this.getCollapseStyle(attributes);
            const btn = this.upsert('collapse', Badge, collapseStyle, container);

            if (btn && !Reflect.has(btn, '__bind__')) {
              Reflect.set(btn, '__bind__', true);
              btn.addEventListener(CommonEvent.CLICK, () => {
                const { collapsed } = this.attributes;
                const graph = this.context.graph;
                if (collapsed) graph.expandElement(this.id);
                else graph.collapseElement(this.id);
              });
            }
          }

          getProcessBarStyle(attributes) {
            const { rate, status } = this.data;
            const { radius } = attributes;
            const color = COLORS[status];
            const percent = `${Number(rate) * 100}%`;
            const [width, height] = this.getSize(attributes);
            return {
              x: -width / 2,
              y: height / 2 - 4,
              width: width,
              height: 4,
              radius: [0, 0, radius, radius],
              fill: `linear-gradient(to right, ${color} ${percent}, ${GREY_COLOR} ${percent})`,
            };
          }

          drawProcessBarShape(attributes, container) {
            const processBarStyle = this.getProcessBarStyle(attributes);
            this.upsert('process-bar', GRect, processBarStyle, container);
          }

          getKeyStyle(attributes) {
            const keyStyle = super.getKeyStyle(attributes);
            return {
              ...keyStyle,
              fill: '#fff',
              lineWidth: 1,
              stroke: GREY_COLOR,
            };
          }

          render(attributes = this.parsedAttributes, container) {
            super.render(attributes, container);
            this.drawLabelShape(attributes, container);
            this.drawPriceShape(attributes, container);
            this.drawCurrencyShape(attributes, container);
            this.drawPercentShape(attributes, container);
            this.drawTriangleShape(attributes, container);
            this.drawVariableShape(attributes, container);
            this.drawProcessBarShape(attributes, container);
            this.drawCollapseShape(attributes, container);
          }
        }

        register(ExtensionCategory.NODE, 'tree-node', TreeNode);

        const graph = new Graph({
          container: 'org-chart',
          data: treeToGraphData(<?php echo json_encode($treeData, JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>, {
            getNodeData: (datum, depth) => {
              if (!datum.style) datum.style = {};
              datum.style.collapsed = depth >= 2;
              if (!datum.children) return datum;
              const { children, ...restDatum } = datum;
              return { ...restDatum, children: children.map((child) => child.id) };
            },
          }),
          node: {
            type: 'tree-node',
            style: {
              size: [202, 60],
              ports: [{ placement: 'left' }, { placement: 'right' }],
              radius: 4,
            },
          },
          edge: {
            type: 'cubic-horizontal',
            style: {
              stroke: GREY_COLOR,
            },
          },
          layout: {
            type: 'indented',
            direction: 'LR',
            dropCap: false,
            indent: 300,
            getHeight: () => 60,
            preLayout: false,
          },
          behaviors: ['zoom-canvas', 'drag-canvas'],
        });

        graph.once(GraphEvent.AFTER_RENDER, () => {
          graph.fitView();
        });

        graph.render();

        function refreshChart() {
          location.reload();
        }
      </script>
    </body>
</html>
