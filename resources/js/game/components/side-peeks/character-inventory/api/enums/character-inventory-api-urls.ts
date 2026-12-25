export enum CharacterInventoryApiUrls {
  CHARACTER_INVENTORY = '/character/{character}/inventory',
  CHARACTER_QUEST_ITEMS = '/character/{character}/quest-items',
  CHARACTER_GEM_BAG = '/character/{character}/gem-bag',
  CHARACTER_USABLE_ITEMS = '/character/{character}/usable-items',
  CHARACTER_SET_CHOICES = '/character/{character}/inventory/sets',
  CHARACTER_SET_OPTIONS = '/character/{character}/inventory/set-options',
  CHARACTER_HOLY_OIL_TARGET_SET_OPTIONS = '/character/{character}/inventory/holy-oil-target-set-options',
  CHARACTER_SET_ITEMS = '/character/{character}/inventory/set-items',
  CHARACTER_SET_EQUIPPABLITY_DETAILS = '/character/{character}/inventory-set-equippability-details/{inventorySet}',
  CHARACTER_INVENTORY_ITEM = '/character/{character}/inventory/item',

  CHARACTER_SELL_SELECTED = '/character/{character}/inventory/sell-selected',
  CHARACTER_DESTROY_SELECTED = '/character/{character}/inventory/destroy-selected',
  CHARACTER_DISENCHANT_SELECTED = '/character/{character}/inventory/disenchant-selected',

  CHARACTER_INVENTORY_COMPARISON = '/character/{character}/inventory/comparison',
  CHARACTER_EQUIP_ITEM = '/character/{character}/inventory/equip-item',

  CHARACTER_INVENTORY_SELL_ITEM = '/character/{character}/inventory/sell-item',
  CHARACTER_INVENTORY_DESTROY_ITEM = '/character/{character}/inventory/destroy',
  CHARACTER_INVENTORY_DISENCHANT_ITEM = '/character/{character}/inventory/disenchant-item',

  CHARACTER_MOVE_ITEM_TO_SET = '/character/{character}/inventory/move-to-set',

  CHARACTER_EQUIP_SET = '/character/{character}/inventory-set/equip/{inventorySet}',
  CHARACTER_UNEQUIP = '/character/{character}/inventory/unequip',
  CHARACTER_EMPTY_SET = '/character/{character}/inventory-set/{inventorySet}/remove-all',
  CHARACTER_REMOVE_FROM_SET = '/character/{character}/inventory-set/remove',
  CHARACTER_RENAME_SET = '/character/{character}/inventory-set/rename-set',
  CHARACTER_SAVE_EQUIPPED_AS_SET = '/character/{character}/inventory/save-equipped-as-set',
  CHARACTER_SET_SELL_SELECTED = '/character/{character}/inventory-set/sell-selected',
  CHARACTER_SET_DISENCHANT_SELECTED = '/character/{character}/inventory-set/disenchant-selected',
  CHARACTER_SET_DESTROY_SELECTED = '/character/{character}/inventory-set/destroy-selected',
  CHARACTER_SET_SELL_ALL = '/character/{character}/inventory-set/sell-all',
  CHARACTER_SET_DISENCHANT_ALL = '/character/{character}/inventory-set/disenchant-all',
  CHARACTER_SET_DESTROY_ALL = '/character/{character}/inventory-set/destroy-all',
}
