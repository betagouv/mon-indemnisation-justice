import { Container } from "inversify";
import {
  LocalStorageTestEligibiliteDelaiDeraisonnableManager,
  TestEligibiliteDelaiDeraisonnableManagerInterface,
} from "@/apps/public/delaiDeraisonnable/services/TestEligibiliteDelaiDeraisonnableManager";

const container: Container = new Container();

container
  .bind<TestEligibiliteDelaiDeraisonnableManagerInterface>(
    TestEligibiliteDelaiDeraisonnableManagerInterface.$,
  )
  .to(LocalStorageTestEligibiliteDelaiDeraisonnableManager)
  .inSingletonScope();

export { container };
