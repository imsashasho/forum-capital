import asyncRequest from './async/async';

async function getFloor(conf) {
  let config = {
    url: `${defaultStaticPath}/dataFloor.json`,
  };
  if (window.status != 'local') {
    config = {
      url: `/api/v1/floor?building=${conf.build}&section=${conf.section}&floor=${conf.floor}`,
      method: 'get',
      // data: {
      //   action: 'getFloor',
      //   ...conf,
      // },
    };
  }
  const floorData = await asyncRequest(config);

  return floorData;
}

export default getFloor;
