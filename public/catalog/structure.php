<?php
require "../connect.php";
// if(isset($_GET['value_test'])){$var = $_GET['value_test'];}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
  <meta http-equiv="Cache-Control" content="no-cache" />
  <meta http-equiv="Cache-Control" content="max-age=60, must-revalidate" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Структура</title>

  <script src="/js/g6.min.js"></script>
  <link rel="shortcut icon" href="/images/favicon.ico" type="image/x-icon">
  <link rel="stylesheet" href="/css/bootstrap.min.css" />
  <script src="/js/jquery-3.4.1.min.js"></script>
  <script src="/js/bootstrap.min.js"></script>
  <script src="/js/structureG6.js"></script>
  <script src="/data/1.js"></script>
  <style type="text/css">
  body { margin: 0; }
  #container, #unitarea { position: absolute; } 
  #unitarea { 
    overflow: auto; 
    padding: 10px; 
    /*background: #afeeee; */
  }
  #container { overflow: hidden; padding: 10px; }
  #header {
    height: 78px; /* Высота слоя */
    /*background: #FFFFFF; border-bottom: 2px solid #7B5427;*/
  }
  #header h1 { padding: 20px; margin: 0; }
  #container { 
    width: 80%; 
    /*background: #eeffff; */
    border-right: 1px solid #231F20;
    /*width: 80%; background: #afeeee; border-right: 1px solid #231F20;*/
    top: 82px; /* Расстояние от верхнего края */ 
    bottom: 0; /* Расстояние снизу  */
  }
  #unitarea {
    top: 82px; /* Расстояние от верхнего края */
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
    border-radius = 4px;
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
  <div id="header" style="
    margin-top: 10px;
"><!--/* Структура ОАО Интеграл */ -->
    <div class="input-group mb-3">
      <!-- <div class="input-group-prepend">
        <span class="input-group-text" id="inputGroup-sizing-default">Выбрать подразделение</span>
      </div> -->
      <?php require_once 'list_unit2.php'; ?>
      <input type="text" class="form-control" id="findPhone" placeholder="Поиск по номеру" aria-label="Поиск по номеру" aria-describedby="basic-addon2">
      <div class="input-group-append">
        <button class="btn btn-outline-secondary" type="button" onclick="findNumber()">Найти</button>
      </div>
    </div>


  </div>
  <div id="container">


  </div>
  <div id="unitarea">

  </div>

  <script>
     // mocked data
     // console.log(convertdata);

     const mockData = convertdata;
     const colors = {
      B: '#5B8FF9',
      R: '#F46649',
      Y: '#EEBC20',
      G: '#5BD8A6',
      DI: '#A7A7A7',
    };

//  组件props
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

// const descriptionDiv = document.createElement('div');
// descriptionDiv.innerHTML = 'Wait for the layout to complete...';

const container = document.getElementById('container');

// container.appendChild(descriptionDiv);

const width = container.scrollWidth;
const height = container.scrollHeight || 600;
///Plugins
const grid = new G6.Grid();
const minimap = new G6.Minimap({
  size: [100, 75],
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
  handleClick: (code, graph) => {
    if (code === 'add') {

    } else if (code === 'focus') {
      // focusNode(16)

      // toolbar.undo();
    } else if (code === 'find') {
      // var findPhone=document.getElementById('findPhone').value;
      // findNumber(findPhone)


    }
  },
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
    default: ['brush-select', 'zoom-canvas', 'drag-canvas'],
  },
  fitView: true,
  animate: true,
  defaultNode: {
    type: 'flow-rect',
    // labelCfg: {
    //         style: {
    //           fill: '#fff',
    //         },
    //       },
  },
  nodeStateStyles: {
    // node style of active state
    active: {
      fill:'red',
      fillOpacity: 0.8,
    },
    // node style of selected state
    selected: {
      fill:'black',
      lineWidth: 5,
    },
  },
  defaultEdge: {
    type: 'cubic-horizontal',
    style: {
      stroke: '#000000',//'#CED4D9',
    },
  },
  layout: {
    type: 'compactBox',
    direction: 'LR',
    // dropCap: false,
    // indent: 900,
    // getHeight: () => {
    //   return 30;
    // },
    getId: function getId(d) {
      // console.log(':::',d.id)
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
};

// 自定义节点、边
// Пользовательские узлы и ребра
const registerFn = () => {
  /**
   * 自定义节点
   * Пользовательский узел
   */
   G6.registerNode(
    'flow-rect',
    {
      shapeType: 'flow-rect',
      draw(cfg, group) {
        const {
          name = '',
          shortname = '',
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
          fill: '#C6E5FF',//'#fff',//фон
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
          fill: colors.Rice,//фон
          radius: [4, 4, 0, 0],
          stroke: grey,//контур
          opacity: 1,
          name: 'name-rect-red'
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
            text: name.length > 28 ? name.substr(0, 28) + '...' : name,// обрезать
            // text: name.replace(/(.{25})/g, '$1\n'), //с переносом
            fontSize: 16,
            opacity: 1,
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
              fontSize: 20,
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
      const nodeName = e.item.getModel().name;
      let formatedNodeName = '';
      for (let i = 0; i < nodeName.length; i++) {
        formatedNodeName = `${formatedNodeName}${nodeName[i]}`;
        if (i !== 0 && i % 51 === 0) formatedNodeName = `${formatedNodeName}<br/>`;
      }
      outDiv.innerHTML = `${formatedNodeName}`;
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
    plugins: [tooltip, minimap, toolbar, grid],
  });
  if (typeof onInit === 'function') {
    onInit(graph);
  }
  
  graph.data(data);
  graph.render();
  graph.fitView([20, 10, 20, 15]);
  // graph.on('node:mouseover', (e) => {
  //   const shape = e.target;
  //   const node = e.item
  // console.log(shape)
  // // shape.attrs.stroke= 'red'
  // if (shape.attrs.name === 'name-rect'){
  //   shape.attrs.fill= 'red'
  //   // console.log('red')
  // }
  // graph.layout();
  //   });
  //   graph.on('node:mouseout', (e) => {
  //   const shape = e.target;
  //   const node = e.item
  // console.log(shape)
  // // shape.attrs.stroke= 'red'
  // if (shape.attrs.name === 'name-rect'){
  //   shape.attrs.fill= '#fff'
  //   // console.log('red')
  // }
  // graph.layout();
  //   });
  // graph.setMode('custom')
  // const mode = graph.getCurrentMode();

  // console.log(mode)
  // graph.fitCenter();

// graph.on('afterlayout', () => {
//   descriptionDiv.innerHTML = '';


  // graph.zoom(config.defaultZoom || 1);
  // console.log(graph)


  const handleCollapse = (e) => {
    const target = e.target;
    const id = target.get('modelId');
    const item = graph.findById(id);
    // console.log('Start handleCollapse: '+id)
    const nodeModel = item.getModel();
    nodeModel.collapsed = !nodeModel.collapsed;
    if(nodeModel.collapsed===false){console.log('Разворачиваю нод: '+id)}else{console.log('Сворачиваю нод: '+id)}
    graph.layout();
    // graph.focusItem(item);
    // graph.render();
    graph.setItemState(item, 'collapse', nodeModel.collapsed);
  };


  graph.on('collapse-text:click', (e) => {
    handleCollapse(e);
  });
  // graph.on('collapse-back:click', (e) => {
  //   handleCollapse(e);
  // });

  graph.on('node:click', (ev) => {
    const shape = ev.target;
  const node = ev.item;
  console.log('Выбран нод: ',node._cfg.model.id)
  // const item = graph.findById(node._cfg.model.id);
  // const gr = item.getContainer();
  var unit_id=node._cfg.model.id;
      // graph.focusItem(node);
      $.ajax({
        url:"/structure/select_all_units.php",
        method:"POST",
        data:{unit_id:unit_id},
        success:function(data)
        {
          $('#unitarea').html(data);

        },

  });

    // console.log('начинаем фокусировку')
    // graph.focusItem(node);
  });



};

initGraph(data);

  // Find the item instance by id
let item = graph.findById(715);
// item.changeVisibility(false);
console.log(item);
graph.hideItem(item);
let item2 = graph.findById(716);
// item2.changeVisibility(false);
console.log(item2);
graph.hideItem(item2);
let item3 = graph.findById(717);
// item3.changeVisibility(false);
console.log(item3);
graph.hideItem(item3);
let item4 = graph.findById(718);
// item4.changeVisibility(false);
console.log(item4);
graph.hideItem(item4);

// equal to
// graph.showItem('nodeId');

// graph.on('node:mouseenter', (evt) => {
//   console.log('node:mouseenter')
//   const { item } = evt;
//   graph.setItemState(item, 'active', true);
// });

// graph.on('node:mouseleave', (evt) => {
//   const { item } = evt;
//   graph.setItemState(item, 'active', false);
// });

// graph.on('node:click', (evt) => {
//   const { item } = evt;
//   graph.setItemState(item, 'selected', true);
// });

// graph.on('canvas:click', (evt) => {
//   graph.getNodes().forEach((node) => {
//     graph.clearItemStates(node);
//   });
// });

if (typeof window !== 'undefined')
  window.onresize = () => {
    if (!graph || graph.get('destroyed')) return;
    if (!container || !container.scrollWidth || !container.scrollHeight) return;
    graph.changeSize(container.scrollWidth, container.scrollHeight);
  };
</script>
</body>
</html>