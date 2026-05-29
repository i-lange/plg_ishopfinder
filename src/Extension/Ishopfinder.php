<?php
/**
 * @package    plg_ishopfinder
 * @author     Pavel Lange <pavel@ilange.ru>
 * @link       https://github.com/i-lange/plg_ishopfinder
 * @copyright  (C) 2025 Pavel Lange <https://ilange.ru>
 * @license    GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\Finder\Ishopfinder\Extension;

use Exception;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Document\Document;
use Joomla\CMS\Router\SiteRouterAwareTrait;
use Joomla\CMS\Table\Table;
use Joomla\CMS\User\UserFactoryAwareTrait;
use Joomla\Component\Finder\Administrator\Indexer\Adapter;
use Joomla\Component\Finder\Administrator\Indexer\Helper;
use Joomla\Component\Finder\Administrator\Indexer\Indexer;
use Joomla\Component\Finder\Administrator\Indexer\Result;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Database\DatabaseQuery;
use Joomla\Registry\Registry;
use Ilange\Component\Ishop\Site\Helper\RouteHelper;

defined('_JEXEC') or die;

/**
 * Плагин Ishopfinder для индексации
 * @since 1.0.0
 */
final class Ishopfinder extends Adapter
{
    use SiteRouterAwareTrait;
    use DatabaseAwareTrait;
    use UserFactoryAwareTrait;

    /**
     * Идентификатор плагина
     * @var string
     * @since 1.0.0
     */
    protected $context = 'Ishopfinder';

    /**
     * Имя расширения
     * @var string
     * @since 1.0.0
     */
    protected $extension = 'com_ishop';

    /**
     * Макет, используемый при отображении результатов
     * @var string
     * @since 1.0.0
     */
    protected $layout = 'product';

    /**
     * Тип контента для индексации
     * @var Document
     * @since 1.0.0
     */
    protected $type_title = 'IshopProduct';

    /**
     * Имя таблицы
     * @var Document
     * @since 1.0.0
     */
    protected $table = '#__ishop_products';

    /**
     * Поле, в котором хранится состояние публикации
     * @var Document
     * @since 1.0.0
     */
    protected $state_field = 'state';

    /**
     * Загрузка языкового файла при инстанцировании
     * @var bool
     * @since 1.0.0
     */
    protected $autoloadLanguage = true;

    /**
     * Метод обновления информации при изменении категории элемента.
     * Этот метод вызывается, когда категория элемента публикуется или
     * снимается с публикации.
     *
     * @param   string   $extension  Расширение, категория которого была обновлена
     * @param   array    $pks        Список идентификаторов контента, состояние которого изменилось
     * @param   integer  $value      Значение состояния, на которое оно было изменено
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function onFinderCategoryChangeState($extension, $pks, $value)
    {
        if ($extension === 'com_ishop') {
            $this->categoryStateChange($pks, $value);
        }
    }


    /**
     * Метод удаления информации об удаленных товарах
     * Это событие будет запускаться при удалении товаров и при удалении индексированного элемента
     *
     * @param   string  $context  Контекст выполняемого действия.
     * @param   Table   $table    Объект Таблицы, содержащий удаляемую запись
     *
     * @return  void
     *
     * @since   1.0.0
     * @throws  Exception
     */
    public function onFinderAfterDelete($context, $table): void
    {
        if ($context === 'com_ishop.product') {
            $id = $table->id;
        } elseif ($context === 'com_finder.index') {
            $id = $table->link_id;
        } else {
            return;
        }

        $this->remove($id);
    }


    /**
     * Метод определения изменения уровня доступа к элементу
     *
     * @param   string   $context  Контекст, передаваемый плагину
     * @param   Table    $row      Объект Таблицы
     * @param   bool     $isNew    Если контент был только что создан
     *
     * @return  void
     *
     * @since   1.0.0
     * @throws  Exception
     */
    public function onFinderAfterSave($context, $row, $isNew): void
    {
        if ($context === 'com_ishop.product') {
            if (!$isNew && $this->old_access != $row->access) {
                $this->itemAccessChange($row);
            }

            $this->reindex($row->id);
        }

        if ($context === 'com_categories.category') {
            if (!$isNew && $this->old_cataccess != $row->access) {
                $this->categoryAccessChange($row);
            }
        }
    }


    /**
     * Метод повторной индексации информации для сохранённого элемента
     * Это событие происходит до фактического сохранения данных,
     * поэтому мы помещаем элемент в очередь для последующей индексации.
     *
     * @param   string   $context  Контекст, передаваемый плагину
     * @param   Table    $row      Объект Таблицы
     * @param   bool     $isNew    Если контент был только что создан
     *
     * @return  bool
     *
     * @throws  Exception
     * @since   1.0.0
     */
    public function onFinderBeforeSave($context, $row, $isNew)
    {
        if ($context === 'com_ishop.product') {
            if (!$isNew) {
                $this->checkItemAccess($row);
            }
        }

        if ($context === 'com_categories.category') {
            if (!$isNew) {
                $this->checkCategoryAccess($row);
            }
        }

        return true;
    }


    /**
     * Метод обновления информации для элементов, которые были изменены
     * вне экрана редактирования. Этот метод запускается, когда элемент публикуется,
     * снимается с публикации, архивируется или извлекается из архива
     * в представлении списка товаров
     *
     * @param   string   $context  Контекст, передаваемый плагину
     * @param   array    $pks      Список идентификаторов контента, состояние которого изменилось
     * @param   integer  $value    Значение состояния, на которое оно было изменено
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function onFinderChangeState($context, $pks, $value)
    {
        if ($context === 'com_ishop.product') {
            $this->itemStateChange($pks, $value);
        }

        if ($context === 'com_plugins.plugin' && $value === 0) {
            $this->pluginDisable($pks);
        }
    }


    /**
     * Метод запуска индексатора
     *
     * @return  bool
     *
     * @since   1.0.0
     */
    protected function setup()
    {
        return true;
    }


    /**
     * Метод для индексирования элемента. Элемент должен быть объектом Result
     *
     * @param   Result  $item  Элемент для индексации объект Result
     *
     * @return  void
     *
     * @since   1.0.0
     * @throws  Exception
     */
    protected function index(Result $item)
    {
        if (ComponentHelper::isEnabled($this->extension) === false) {
            return;
        }

        $item->setLanguage();

        $item->context = 'com_ishop.product';

        // Инициализируем параметры элемента
        $registry     = new Registry($item->params);
        $item->params = clone ComponentHelper::getParams('com_ishop', true);
        $item->params->merge($registry);

        $item->metadata = new Registry($item->metadata);

        // Trigger the onContentPrepare event.
        $item->summary = Helper::prepareContent($item->summary, $item->params, $item);
        $item->body    = Helper::prepareContent($item->body, $item->params, $item);

        // Создаем URL-адрес в качестве идентификатора для повторного распознавания элементов
        $item->url = $this->getUrl($item->id, $this->extension, $this->layout);

        // Создаем необходимую информацию о маршруте
        $item->route = RouteHelper::getProductRoute($item->id, $item->catid, $item->language);

        // Получите заголовок меню, если он существует
        $item->title = $item->prefix . ' ' . $item->manufacturer . ' ' . $item->title;

        // Индексируем изображение предварительного просмотра
        $images = $item->images ? json_decode($item->images) : false;
        if ($images && !empty($images->image_small)) {
            $item->imageUrl = $images->image_small;
            $item->imageAlt = $images->image_small_alt ?? '';
        }
        $item->metaauthor = $item->metadata->get('author');


        // Обработка метаданных товара
        //$item->addInstruction(Indexer::META_CONTEXT, 'metakey');
        //$item->addInstruction(Indexer::META_CONTEXT, 'metadesc');
        //$item->addInstruction(Indexer::META_CONTEXT, 'metaauthor');
        //$item->addInstruction(Indexer::META_CONTEXT, 'author');
        //$item->addInstruction(Indexer::META_CONTEXT, 'created_by_alias');
        // Специальное поле для поискового индекса
        //$item->addInstruction(Indexer::META_CONTEXT, 'search_keys');

        // Данные таксономии типов
        $item->addTaxonomy('Type', 'IshopProduct');

        // Данные таксономии категорий
        $categories = $this->getApplication()->bootComponent('com_ishop')->getCategory(['published' => false, 'access' => false]);
        $category   = $categories->get($item->catid);

        // Категория не существует, выходим
        if (!$category) {
            return;
        }

        $item->addNestedTaxonomy(
            'Category',
            $category,
            $this->translateState($category->published), $category->access, $category->language);

        // Данные языковой таксономии
        $item->addTaxonomy('Language', $item->language);

        // Дополнительные материалы
        Helper::getContentExtras($item);

        // Индексация элемента
        $this->indexer->index($item);
    }


    /**
     * Метод для получения SQL-запроса, используемого для получения списка товаров
     *
     * @param   mixed  $query  DatabaseQuery объект или null
     *
     * @return  DatabaseQuery
     *
     * @since   1.0.0
     */
    protected function getListQuery($query = null)
    {
        $db = $this->getDatabase();

        // Проверка, можем ли мы использовать предоставленный $query
        $query = $query instanceof DatabaseQuery ? $query : $db->getQuery(true)
            ->select('a.id, a.title, a.alias, a.introtext AS summary, a.search_keys AS body')
            ->select('a.images, a.search_keys')
            ->select('a.state, a.catid, a.created AS start_date, a.created_by')
            ->select('a.created_by_alias, a.modified, a.modified_by, a.attribs AS params')
            ->select('a.metakey, a.metadesc, a.metadata, a.language, a.access, a.version, a.ordering')
            ->select('a.publish_up AS publish_start_date, a.publish_down AS publish_end_date')
            ->select('c.title AS category, c.published AS cat_state, c.access AS cat_access')
            ->select('manufacturer.title AS manufacturer, prefix.title AS prefix');

        // Обработка части запроса, содержащей псевдоним CASE WHEN
        $case_when_item_alias = ' CASE WHEN ';
        $case_when_item_alias .= $query->charLength('a.alias', '!=', '0');
        $case_when_item_alias .= ' THEN ';
        //$a_id = $query->castAsChar('a.id');
        $a_id = $query->castAs('CHAR', 'a.id');
        $case_when_item_alias .= $query->concatenate([$a_id, 'a.alias'], ':');
        $case_when_item_alias .= ' ELSE ';
        $case_when_item_alias .= $a_id . ' END as slug';
        $query->select($case_when_item_alias);

        $case_when_category_alias = ' CASE WHEN ';
        $case_when_category_alias .= $query->charLength('c.alias', '!=', '0');
        $case_when_category_alias .= ' THEN ';
        //$c_id = $query->castAsChar('c.id');
        $c_id = $query->castAs('CHAR', 'c.id');
        $case_when_category_alias .= $query->concatenate([$c_id, 'c.alias'], ':');
        $case_when_category_alias .= ' ELSE ';
        $case_when_category_alias .= $c_id . ' END as catslug';
        $query->select($case_when_category_alias);

        $query
            ->select('u.name')
            ->from('#__ishop_products AS a')
            ->join('LEFT', '#__categories AS c ON c.id = a.catid')
            ->join('LEFT', '#__users AS u ON u.id = a.created_by')
            ->join('LEFT', '#__ishop_manufacturers AS manufacturer ON manufacturer.id = a.manufacturer_id')
            ->join('LEFT', '#__ishop_prefixes AS prefix ON prefix.id = a.prefix_id');

        return $query;
    }
}