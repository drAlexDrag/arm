<?php
// Подключение вспомогательного файла для проверки авторизации
require_once '../auth.php';
require_once '../config/database.php'; // Подключение к БД
require_once '../data/converter.php';?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="Cache-Control" content="no-cache" />
    <meta http-equiv="Cache-Control" content="max-age=60, must-revalidate" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Редактор</title>

<script src="/js/g6.min.js"></script>
<link rel="shortcut icon" href="../images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="../css/bootstrap.min.css" />
    <!-- <script src="../js/jquery-3.4.1.min.js"></script> -->
    <!-- <script src="../js/bootstrap.min.js"></script> -->
<!-- <script src="../js/structureG6Edit.js"></script> -->
<script src="../data/1.js"></script>
<style type="text/css">
   body { margin: 0; }
   #container, #unitarea, #phones { position: absolute; } 
   #unitarea, #phones { overflow: auto; padding: 10px; background: #afeeee;}
   #container { overflow: hidden; padding: 10px; }
   #header {
    height: 80px; /* Высота слоя */
    background: #e6ffff; /*border-bottom: 2px solid #7B5427;*/
   }
   #header h1 { padding: 20px; margin: 0;  }
   #phones { 
    width: 20%; background: #afeeee; border-right: 1px solid #231F20;
    top: 80px; /* Расстояние от верхнего края */ 
    bottom: 0; /* Расстояние снизу  */
   }
   #container { 
    left: 20%;
    width: 60%; background: #afeeee; border-right: 1px solid #231F20;
    top: 80px; /* Расстояние от верхнего края */ 
    bottom: 0; /* Расстояние снизу  */
   }
   #unitarea {
    top: 80px; /* Расстояние от верхнего края */
    left: 80%; /* Расстояние от левого края */ 
    bottom: 0; right: 0;
   }
     .g6-component-tooltip {
    /*background-color: rgba(0,0,0, 0.65);*/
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
    top: 80px;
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


  .box {
  border: 3px solid #666;
  background-color: #ddd;
  border-radius: .5em;
  padding: 10px;
  cursor: move;
}
  </style>

</head>
<body>

  <!-- <p id="p1" draggable="true">Данный элемент является перетаскиваемым.</p> -->
<!-- <div id="header"> /* Структура ОАО Интеграл */<button class="btn-primary" onclick="reloadGrapf()">Обновить граф</button> -->
  <!-- <button type="button" class="btn btn-primary" data-toggle="collapse" data-target="#selectunit">Выбрать подразделение</button> -->
  <!-- <button type="button" class="btn btn-primary" data-toggle="collapse" data-target="#changeunit">Добавить\Изменить подразделение</button> -->
  <div id="selectunit">
    <div class="input-group-prepend">
    <!-- <span class="input-group-text" id="inputGroup-sizing-default">Выбрать подразделение</span> -->

  </div>
 
  </div>
<div class="input-group mb-3">
  <!-- <div class="input-group-prepend">
    <select><option value="0">Поиск по номеру</option><option value="1">Показать номера вне структуры</option></select>
  </div> -->
  <!-- <div class="input-group-prepend">
    <span class="input-group-text" id="inputGroup-sizing-default">Выбрать номер</span>
  </div> -->
  
  <input type="text" class="form-control loadPhone" id="loadPhone" placeholder="Номер телефона... Четыре единицы выведут номера вне структуры." aria-label="" aria-describedby="basic-addon2">
  <button class="btn btn-outline-secondary" type="button" onclick="loadPhone()">Поиск</button>
  <div class="input-group-prepend" id="lp" style="max-width: 20%;"></div>
  <!-- <?php //require_once 'list_phone.php'; ?> -->

 <!-- <input type="text" class="form-control" id="findPhone" placeholder="Поиск номера в структуре" aria-label="Поиск по номеру" aria-describedby="basic-addon2">
  <div class="input-group-append">
    <button class="btn btn-outline-secondary" type="button" onclick="findNumber()">Найти</button>
  </div> -->
</div>

<div class="input-group mb-3 collapse" id="changeunit">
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


<div id="phones">

  
  </div>

  <div id="container">

  
  </div>
  <div id="unitarea">

  </div>

<script>
     // mocked data

const mockData = convertdata;
const colors = {
  B: '#5B8FF9',
  R: '#F46649',
  Y: '#EEBC20',
  G: '#5BD8A6',
  DI: '#A7A7A7',
  Rice: '#FAF5EF',
};

//  组件props
const props = {
  data: mockData,
  config: {
    padding: [20, 50],
    defaultLevel: 3,
    defaultZoom: 0.9,
    modes: { default: ['zoom-canvas', 'drag-canvas'] },
  },
};

const container = document.getElementById('container');
const descriptionDiv = document.createElement('div');
const descriptionDiv2 = document.createElement('div');
descriptionDiv.innerHTML ='Двойной клик-показать номера принадлежащие структурной единице.';
descriptionDiv2.innerHTML ='Для изменения принадлежности номера структурной единице. Переместить номер в структуру.';
container.appendChild(descriptionDiv);
container.appendChild(descriptionDiv2);
const width = container.scrollWidth;
const height = container.scrollHeight || 500;
//Мини карта
const minimap = new G6.Minimap({
  size: [150, 100],
});
const toolbar = new G6.ToolBar({
  // container: tc,
  className: 'g6-toolbar-ul',
  getContent: () => {
    return`
    <div class="btn-group">
  <button type="button" class="btn btn-primary" onclick="setOption()">На главную</button>
  <button type="button" class="btn btn-primary" onclick="reloadGrapf()">Обновить граф</button>
</div>`;
  },
  // handleClick: (code, graph) => {
  //   if (code === 'add') {

  //   } else if (code === 'focus') {
  //     // focusNode(16)

  //     // toolbar.undo();
  //   } else if (code === 'find') {
  //     // var findPhone=document.getElementById('findPhone').value;
  //     // findNumber(findPhone)


  //   }
  // },
});
const contextMenu = new G6.Menu({
  getContent(evt) {
    let header;
    if (evt.target && evt.target.isCanvas && evt.target.isCanvas()) {
      header = 'Canvas ContextMenu';
    } else if (evt.item) {
      const itemType = evt.item.getModel().name;
      header = `${itemType.toUpperCase()}`;
      // header = `ContextMenu`;
    }
    return `
    <h3>${header}</h3>`;
  },
  handleMenuClick: (target, item) => {
    console.log(target, item);
  },
  // offsetX and offsetY include the padding of the parent container
  // 需要加上父级容器的 padding-left 16 与自身偏移量 10
  offsetX: 16 + 10,
  // 需要加上父级容器的 padding-top 24 、画布兄弟元素高度、与自身偏移量 10
  offsetY: 0,
  // the types of items that allow the menu show up
  // 在哪些类型的元素上响应
  itemTypes: ['node', 'edge', 'canvas'],
});

// 默认配置
const defaultConfig = {
  width,
  height,
  modes: {
    default: ['zoom-canvas', 'drag-canvas'],
  },
  fitView: true,
  animate: true,
  defaultNode: {
    type: 'flow-rect',
  },
  defaultEdge: {
    type: 'cubic-horizontal',
    style: {
      stroke: '#000000',//'#CED4D9',
      // endArrow: true,
    },
  },
  layout: {
    type: 'compactBox',
    direction: 'LR',
    // dropCap: false,
    // indent: 400,
    // getHeight: () => {
    //   return 30;
    // },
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
      return 80;
    },
  },
};

// 自定义节点、边
const registerFn = () => {
  /**
   * 自定义节点
   */
   G6.registerNode(
    'flow-rect',
    {
      shapeType: 'flow-rect',
      draw(cfg, group) {
        const {
          name = '',
          shortname = '',
          // variableName,
          // variableValue,
          // variableUp,
          label,
          collapsed,
          currency,
          status,
          rate,
        } = cfg;
        const grey = '#000000';
        // 逻辑不应该在这里判断
        const rectConfig = {
          width: 262,
          height: 60,
          lineWidth: 1,
          fontSize: 12,
          fill: '#C6E5FF',//фон
          radius: 4,
          stroke: grey,//контур
          opacity: 1,
          name: 'name-rect'
        };

        const nodeOrigin = {
          x: -rectConfig.width / 2,
          y: -rectConfig.height / 2,
        };

        const textConfig = {
          textAlign: 'left',
          textBaseline: 'bottom',
        };
//сам контейнер
        const rect = group.addShape('rect', {
          attrs: {
            x: nodeOrigin.x,
            y: nodeOrigin.y,
            ...rectConfig,
          },
        });


        /////
        const rectConfigRed = {
          width: 262,
          height: 20,
          lineWidth: 1,
          fontSize: 12,
          // fill: colors.Rice,//фон
          fill: '#C6E5FF',
          radius: [4, 4, 0, 0],
          stroke: grey,//контур
          opacity: 1,
          name: 'name-rect'
        };
        group.addShape('rect', {
          attrs: {
            x: nodeOrigin.x,
            y: nodeOrigin.y,
            ...rectConfigRed,
          },
        });
        /////

        const rectBBox = rect.getBBox();

        // label title
        group.addShape('text', {
          attrs: {
            ...textConfig,
            x: 12 + nodeOrigin.x,
            y: 40 + nodeOrigin.y,
            text: name.length > 28 ? name.substr(0, 28) + '...' : name,
            fontSize: 16,
            opacity: 1,
            // opacity: name.length == 1? 0 : 1,
            fill: 'black',
            cursor: 'pointer',
          },
          name: 'name-shape',
        });

        // short name
        const price = group.addShape('text', {
          attrs: {
            ...textConfig,
            // textAlign: 'right',
            // textBaseline: 'bottom',
            x: 5 + nodeOrigin.x,
            y: rectBBox.maxY - 42,
            // text: label,
            text: shortname,
            fontSize: 16,
            // fill: '#cc33cc',
            fill: '#000000',
            opacity: 0.85,
          },
        });

        
        // collapse rect
        if (cfg.children && cfg.children.length) {
          group.addShape('rect', {
            attrs: {
              x: rectConfig.width / 2 - 8,
              y: -8,
              width: 16,
              height: 16,
              stroke: 'black',
              // stroke: 'blue',
              cursor: 'pointer',
              fill: '#fff',
            },
            name: 'collapse-back',
            modelId: cfg.id,
          });

          // collpase text
          group.addShape('text', {
            attrs: {
              x: rectConfig.width / 2,
              y: 1,
              textAlign: 'center',
              textBaseline: 'middle',
              text: collapsed ? '<' : '>',
              fontSize: 16,
              cursor: 'pointer',
              fill: '#000000',
            },
            name: 'collapse-text',
            modelId: cfg.id,
          });
        }

        this.drawLinkPoints(cfg, group);
        return rect;
      },
      update(cfg, item) {
        const group = item.getContainer();
        this.updateLinkPoints(cfg, group);
      },
      setState(name, value, item) {
        if (name === 'collapse') {
          const group = item.getContainer();
          const collapseText = group.find((e) => e.get('name') === 'collapse-text');
          if (collapseText) {
            if (!value) {
              collapseText.attr({
                text: '>',
              });
            } else {
              collapseText.attr({
                text: '<',
              });
            }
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
        let controlPoints = cfg.controlPoints; // 指定controlPoints
        if (!controlPoints || !controlPoints.length) {
          const { startPoint, endPoint, sourceNode, targetNode } = cfg;
          const { x: startX, y: startY, coefficientX, coefficientY } = sourceNode
            ? sourceNode.getModel()
            : startPoint;
          const { x: endX, y: endY } = targetNode ? targetNode.getModel() : endPoint;
          let curveStart = (endX - startX) * coefficientX;
          let curveEnd = (endY - startY) * coefficientY;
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



const { data } = props;
let graph = null;

const initGraph = (data) => {
  if (!data) {
    return;
  }
  const { onInit, config } = props;
  const tooltip = new G6.Tooltip({
    // offsetX and offsetY include the padding of the parent container
    offsetX: 20,
    offsetY: 30,
    // the types of items that allow the tooltip show up
    // 允许出现 tooltip 的 item 类型
    itemTypes: ['node'],
    // custom the tooltip's content
    // 自定义 tooltip 内容
    getContent: (e) => {
      const outDiv = document.createElement('div');
      // outDiv.style.padding = '0px 0px 20px 0px';
      // outDiv.class='container-fluid';
      const nodeName = e.item.getModel().name;
      const nodeId = e.item.getModel().id;
      let formatedNodeName = '';
      for (let i = 0; i < nodeName.length; i++) {
        formatedNodeName = `${formatedNodeName}${nodeName[i]}`;
        if (i !== 0 && i % 51 === 0) formatedNodeName = `${formatedNodeName}<br/>`;
      }
      // outNodeId=``;
      // outDiv.innerHTML = `${nodeId}<br/>${nodeName}`;
      outDiv.innerHTML = `${nodeId}<br/>${formatedNodeName}`;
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
    ...config,
    plugins: [tooltip, minimap, contextMenu, toolbar],
  });
  if (typeof onInit === 'function') {
    onInit(graph);
  }
  
  graph.data(data);


  graph.render();
  graph.zoom(config.defaultZoom || 1);

  const handleCollapse = (e) => {
    const target = e.target;
    const id = target.get('modelId');
    const item = graph.findById(id);
    console.log(item)
    const nodeModel = item.getModel();
    nodeModel.collapsed = !nodeModel.collapsed;
    graph.layout();
    graph.setItemState(item, 'collapse', nodeModel.collapsed);
  };
  graph.on('collapse-text:click', (e) => {
    handleCollapse(e);
  });
  graph.on('collapse-back:click', (e) => {
    handleCollapse(e);
  });

graph.on('node:dblclick', (ev) => {  
  const shape = ev.target;
  const node = ev.item;
  document.getElementById('parentId').value=node._cfg.model.id
  document.getElementById('parentName').value=node._cfg.model.name
  var unit_id=node._cfg.model.id;
  if(unit_id!=1){}
    $.ajax({
        url:"/structure/select_all_units.php",
        method:"POST",
        data:{unit_id:unit_id},
        success:function(data)
        {
            $('#unitarea').html(data);   
        },
    // error:function(data)
    // {

    // }
});
  graph.focusItem(node);
});

// graph.on('node:mouseover', (ev) => {
//   const shape = ev.target;
//   const node = ev.item
//   // console.log(node)
//   // shape.attrs.stroke= 'red'
//     if (shape.attrs.name === 'name-rect'){
//       shape.attrs.stroke= 'red'
//     // console.log('red')
//   }
//   graph.layout();
// });

// graph.on('node:mouseout', (ev) => {
// const shape = ev.target;
//   const node = ev.item
//   // console.log(node)
//   // shape.attrs.stroke= 'black'
//     if (shape.attrs.name === 'name-rect'){
//       shape.attrs.stroke= 'black'
//     // console.log('black')
//   }
//   graph.layout();
// });




graph.on('node:drop', (ev) => {
  if(typeDragPhone.contains('dragphone')){
    console.log('ID Phone:'+idDragPhone)
let phone_number_id=idDragPhone
    const shape = ev.target
    const node = ev.item
    var phone_parent_id=node._cfg.model.id
console.log("New parent ID: "+phone_parent_id)

    $.ajax({
        url:"/structure/add_phone_to_unit.php",
        method:"POST",
        data:{phone_parent_id:phone_parent_id, phone_number_id:phone_number_id},
        success:function(data)
        {
            // fetchData()


        },
   
});


}
})

};

initGraph(data);


if (typeof window !== 'undefined')
  window.onresize = () => {
    if (!graph || graph.get('destroyed')) return;
    if (!container || !container.scrollWidth || !container.scrollHeight) return;
    graph.changeSize(container.scrollWidth, container.scrollHeight);
  };
    </script>


  </body>
</html>